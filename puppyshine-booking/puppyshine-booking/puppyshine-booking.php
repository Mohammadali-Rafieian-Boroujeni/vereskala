<?php
/*
Plugin Name: Puppyshine Booking
Description: Einfaches Terminbuchungssystem für Puppyshine (Deutsch UI).
Version: 1.3
Author: YourName
Text Domain: puppyshine-booking
Domain Path: /languages
*/

if (!defined('ABSPATH')) exit;

/* --- Helper: format date YYYY-MM-DD -> DD.MM.YYYY --- */
function psb_format_date_eu($ymd) {
    if (!$ymd) return '';
    $parts = explode('-', $ymd);
    if (count($parts) !== 3) return $ymd;
    return sprintf('%02d.%02d.%04d', intval($parts[2]), intval($parts[1]), intval($parts[0]));
}

/* --- Create DB table on activation --- */
register_activation_hook(__FILE__, 'psb_create_table');
function psb_create_table() {
    global $wpdb;
    $table = $wpdb->prefix . 'psb_appointments';
    $charset = $wpdb->get_charset_collate();
    $sql = "CREATE TABLE IF NOT EXISTS $table (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        name VARCHAR(200) NOT NULL,
        phone VARCHAR(50) NOT NULL,
        email VARCHAR(150),
        service VARCHAR(200),
        date DATE NOT NULL,
        time_slot VARCHAR(50) NOT NULL,
        note TEXT,
        status VARCHAR(20) NOT NULL DEFAULT 'pending',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) $charset;";
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}

/* --- Enqueue assets and localize strings (German) --- */
add_action('wp_enqueue_scripts', 'psb_enqueue_assets');
function psb_enqueue_assets(){
    wp_enqueue_style('psb-style', plugins_url('/assets/psb-style.css', __FILE__));
    wp_enqueue_script('psb-script', plugins_url('/assets/psb-script.js', __FILE__), array('jquery'), null, true);
    wp_localize_script('psb-script', 'psb_ajax', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('psb_nonce'),
        'msg_success' => 'Ihre Terminanfrage wurde erfolgreich gesendet. Wir melden uns bald.',
        'msg_double' => 'Dieser Zeitraum ist bereits gebucht. Bitte wählen Sie einen anderen.',
        'msg_error' => 'Fehler beim Senden. Bitte erneut versuchen.',
        'msg_network' => 'Netzwerkfehler. Bitte versuchen Sie es später erneut.'
    ));
}

/* --- Shortcode: [puppyshine_booking_form] --- */
add_shortcode('puppyshine_booking_form', 'psb_booking_form_shortcode');
function psb_booking_form_shortcode(){
    ob_start(); ?>
    <div class="psb-box">
      <h2>Puppyshine Termin Anfrage ✨</h2>

      <form id="psb-form">
        <label>Vor- und Nachname<span>*</span></label>
        <input type="text" name="name" required>

        <label>Telefonnummer<span>*</span></label>
        <input type="text" name="phone" required>

        <label>E-Mail Adresse</label>
        <input type="email" name="email">

        <label>Gewünschte Dienstleistung</label>
        <select name="service">
          <option value="Haarschnitt & Styling">Haarschnitt & Styling</option>
          <option value="Färben & Strähnen">Färben & Strähnen</option>
          <option value="Make-Up & Hochsteckfrisur">Make-Up & Hochsteckfrisur</option>
        </select>

        <label>Termin Datum<span>*</span></label>
        <input type="date" name="date" required>

        <label>Zeitfenster auswählen<span>*</span></label>
        <select name="time_slot" required>
          <option value="09:00-10:00">09:00 - 10:00</option>
          <option value="10:00-11:00">10:00 - 11:00</option>
          <option value="11:00-12:00">11:00 - 12:00</option>
          <option value="14:00-15:00">14:00 - 15:00</option>
          <option value="15:00-16:00">15:00 - 16:00</option>
        </select>

        <label>Notizen</label>
        <textarea name="note"></textarea>

        <input type="hidden" name="action" value="psb_submit_appointment">
        <button type="submit">Termin Anfragen</button>
      </form>

      <div id="psb-response" style="display:none;"></div>
    </div>
    <?php
    return ob_get_clean();
}

/* --- AJAX handler: save appointment --- */
add_action('wp_ajax_nopriv_psb_submit_appointment', 'psb_handle_submit');
add_action('wp_ajax_psb_submit_appointment', 'psb_handle_submit');

function psb_handle_submit(){
    //check_ajax_referer('psb_nonce', 'security', true);

    global $wpdb;
    $table = $wpdb->prefix . 'psb_appointments';

    $name = sanitize_text_field($_POST['name'] ?? '');
    $phone = sanitize_text_field($_POST['phone'] ?? '');
    $email = sanitize_email($_POST['email'] ?? '');
    $service = sanitize_text_field($_POST['service'] ?? '');
    $date = sanitize_text_field($_POST['date'] ?? '');
    $time_slot = sanitize_text_field($_POST['time_slot'] ?? '');
    $note = sanitize_textarea_field($_POST['note'] ?? '');

    if (empty($name) || empty($phone) || empty($date) || empty($time_slot)) {
        wp_send_json_error(['message' => __('Unvollständige Angaben','puppyshine-booking')]);
    }

    // Prevent double booking (simple)
    $exists = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table WHERE date=%s AND time_slot=%s", $date, $time_slot));
    if ($exists > 0) {
        wp_send_json_error(['message' => 'Dieser Zeitraum ist bereits gebucht. Bitte wählen Sie einen anderen.']);
    }

    $inserted = $wpdb->insert($table, [
        'name'=>$name,
        'phone'=>$phone,
        'email'=>$email,
        'service'=>$service,
        'date'=>$date,
        'time_slot'=>$time_slot,
        'note'=>$note,
        'status'=>'pending'
    ], ['%s','%s','%s','%s','%s','%s','%s','%s']);

    if ($inserted) {
        $id = $wpdb->insert_id;
        $admin_email = get_option('admin_email');

        // format date for emails
        $date_eu = psb_format_date_eu($date);

        /* --- Email to Admin (German) --- */
        $subject_admin = "Neuer Termin bei Puppyshine — #{$id}";
        $message_admin = "Neuer Termin wurde angefragt:\n\n";
        $message_admin .= "ID: {$id}\n";
        $message_admin .= "Name: {$name}\n";
        $message_admin .= "Telefon: {$phone}\n";
        $message_admin .= "E-Mail: {$email}\n";
        $message_admin .= "Dienstleistung: {$service}\n";
        $message_admin .= "Datum: {$date_eu}\n";
        $message_admin .= "Zeitfenster: {$time_slot}\n";
        $message_admin .= "Notizen: {$note}\n\n";
        $message_admin .= "Bitte im Backend prüfen und bestätigen.";

        $headers = array('Content-Type: text/plain; charset=UTF-8');

        wp_mail($admin_email, $subject_admin, $message_admin, $headers);

        /* --- Confirmation email to customer (German) --- */
        if (!empty($email) && is_email($email)) {
            $subject_user = "Bestätigung Ihrer Terminanfrage — Puppyshine #{$id}";
            $message_user = "Hallo {$name},\n\n";
            $message_user .= "vielen Dank für Ihre Terminanfrage bei Puppyshine. Ihre Anfrage wurde erhalten und wir werden den Termin bestätigen.\n\n";
            $message_user .= "Termindetails:\n";
            $message_user .= "ID: {$id}\n";
            $message_user .= "Datum: {$date_eu}\n";
            $message_user .= "Zeitfenster: {$time_slot}\n";
            $message_user .= "Dienstleistung: {$service}\n\n";
            $message_user .= "Falls Sie Fragen haben, antworten Sie einfach auf diese E-Mail oder rufen Sie uns an: {$admin_email}\n\n";
            $message_user .= "Mit freundlichen Grüßen,\nPuppyshine Team";

            wp_mail($email, $subject_user, $message_user, $headers);
        }

        wp_send_json_success(['message' => 'Ihre Terminanfrage wurde erfolgreich gesendet. Wir melden uns bald.']);
    } else {
        wp_send_json_error(['message'=>'Fehler beim Senden. Bitte erneut versuchen.']);
    }
}

/* --- Admin menu: page to list appointments (German) --- */
add_action('admin_menu', 'psb_admin_menu');
function psb_admin_menu(){
    add_menu_page('Puppyshine Termine', 'Puppyshine Termine', 'manage_options', 'puppyshine-appointments', 'psb_admin_page', 'dashicons-clock', 6);
}

function psb_admin_page(){
    global $wpdb;
    $table = $wpdb->prefix . 'psb_appointments';
    $rows = $wpdb->get_results("SELECT * FROM $table ORDER BY created_at DESC");
    echo '<div class="wrap"><h1>Puppyshine - Eingegangene Terminanfragen</h1>';
    echo '<table class="widefat"><thead><tr><th>#</th><th>Name</th><th>Telefon</th><th>E-Mail</th><th>Dienstleistung</th><th>Datum</th><th>Zeitfenster</th><th>Status</th><th>Erstellt</th></tr></thead><tbody>';
    foreach($rows as $r){
        $date_eu = psb_format_date_eu($r->date);
        echo "<tr>
            <td>{$r->id}</td>
            <td>".esc_html($r->name)."</td>
            <td>".esc_html($r->phone)."</td>
            <td>".esc_html($r->email)."</td>
            <td>".esc_html($r->service)."</td>
            <td>".esc_html($date_eu)."</td>
            <td>".esc_html($r->time_slot)."</td>
            <td>".esc_html($r->status)."</td>
            <td>".esc_html($r->created_at)."</td>
        </tr>";
    }
    echo '</tbody></table></div>';
}

/* --- AJAX: get booked time slots for a date --- */
add_action('wp_ajax_nopriv_psb_get_booked_slots', 'psb_get_booked_slots');
add_action('wp_ajax_psb_get_booked_slots', 'psb_get_booked_slots');

function psb_get_booked_slots() {
    check_ajax_referer('psb_nonce', 'security');

    global $wpdb;
    $table = $wpdb->prefix . 'psb_appointments';

    $date = sanitize_text_field($_POST['date'] ?? '');

    if (empty($date)) {
        wp_send_json_error();
    }

    $slots = $wpdb->get_col(
        $wpdb->prepare(
            "SELECT time_slot FROM $table WHERE date = %s",
            $date
        )
    );

    wp_send_json_success($slots);
}
