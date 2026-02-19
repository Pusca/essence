<?php

/**
 * The Liquid Themes Hub Theme
 *
 * Note: Do not add any custom code here. Please use a child theme so that your customizations aren't lost during updates.
 * http://codex.wordpress.org/Child_Themes
 *
 * @link https://codex.wordpress.org/Theme_Development
 * @link https://codex.wordpress.org/Child_Themes
 *
 * Text Domain: 'hub'
 * Domain Path: /languages/
 */

// Starting The Engine / Load the Liquid Framework ----------------
include_once( get_template_directory() . '/liquid/liquid-init.php' );



/**
 * EBX Booking - invio mail da modale (admin-post)
 * Metti in functions.php (tema child) o plugin Code Snippets.
 */

add_action('admin_post_nopriv_ebx_booking_send', 'ebx_booking_send');
add_action('admin_post_ebx_booking_send', 'ebx_booking_send');

function ebx_booking_send() {
  $ref = wp_get_referer();
  if (!$ref) $ref = home_url('/');

  // Honeypot anti-spam
  if (!empty($_POST['website'])) {
    wp_safe_redirect(add_query_arg('ebx_err', rawurlencode('Invio non valido.'), $ref));
    exit;
  }

  // Rate-limit base per IP (60s)
  $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'unknown';
  $key = 'ebx_rate_' . md5($ip);
  if (get_transient($key)) {
    wp_safe_redirect(add_query_arg('ebx_err', rawurlencode('Troppi invii ravvicinati. Riprova tra 1 minuto.'), $ref));
    exit;
  }
  set_transient($key, 1, 60);

  // Sanitizzazione
  $name    = isset($_POST['name']) ? sanitize_text_field($_POST['name']) : '';
  $email   = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
  $day     = isset($_POST['day']) ? sanitize_text_field($_POST['day']) : '';
  $time    = isset($_POST['time']) ? sanitize_text_field($_POST['time']) : '';
  $minutes = isset($_POST['minutes']) ? sanitize_text_field($_POST['minutes']) : '';
  $type    = isset($_POST['type']) ? sanitize_text_field($_POST['type']) : '';
  $note    = isset($_POST['note']) ? sanitize_textarea_field($_POST['note']) : '';
  $privacy = !empty($_POST['privacy']);

  if (!$privacy) {
    wp_safe_redirect(add_query_arg('ebx_err', rawurlencode('Devi accettare il trattamento dati.'), $ref));
    exit;
  }

  if (empty($name) || empty($email) || empty($day) || empty($time) || empty($minutes) || empty($type)) {
    wp_safe_redirect(add_query_arg('ebx_err', rawurlencode('Compila tutti i campi obbligatori.'), $ref));
    exit;
  }

  if (!is_email($email)) {
    wp_safe_redirect(add_query_arg('ebx_err', rawurlencode('Email non valida.'), $ref));
    exit;
  }

  // DESTINATARIO: richiesto da te
  $to = 'puscastanislav@gmail.com';

  $subject = 'Nuova richiesta prenotazione - ' . $type;

  $body  = "Nuova richiesta prenotazione:\n\n";
  $body .= "Nome: {$name}\n";
  $body .= "Email: {$email}\n";
  $body .= "Giorno: {$day}\n";
  $body .= "Ora: {$time}\n";
  $body .= "Durata: {$minutes} min\n";
  $body .= "Tipo: {$type}\n";
  if (!empty($note)) $body .= "\nNote:\n{$note}\n";
  $body .= "\n---\n";
  $body .= "IP: {$ip}\n";
  $body .= "Pagina invio: {$ref}\n";

  $headers = array(
    'Content-Type: text/plain; charset=UTF-8',
    'Reply-To: ' . $name . ' <' . $email . '>',
  );

  $sent = wp_mail($to, $subject, $body, $headers);

  if ($sent) {
    wp_safe_redirect(add_query_arg('ebx_sent', '1', $ref));
  } else {
    wp_safe_redirect(add_query_arg('ebx_err', rawurlencode('Invio fallito. Configura SMTP (es. WP Mail SMTP).'), $ref));
  }
  exit;
}
