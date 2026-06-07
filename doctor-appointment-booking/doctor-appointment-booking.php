<?php
/**
 * Plugin Name:       Doctor Appointment Booking
 * Plugin URI:        https://github.com/github4056/development
 * Description:        Adds a "Doctor Appointment Booking" widget that shows an appointment form (Patient Name, Age, Address, Disease, Appointment Date, Doctor Name) and stores submitted bookings.
 * Version:           1.0.0
 * Author:            github4056
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       doctor-appointment-booking
 *
 * @package DoctorAppointmentBooking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Prevent direct access.
}

define( 'DAB_VERSION', '1.0.0' );
define( 'DAB_TABLE', 'dab_appointments' );

/**
 * Create the appointments table on activation.
 */
function dab_activate() {
	global $wpdb;

	$table_name      = $wpdb->prefix . DAB_TABLE;
	$charset_collate = $wpdb->get_charset_collate();

	$sql = "CREATE TABLE {$table_name} (
		id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
		patient_name VARCHAR(190) NOT NULL,
		patient_age SMALLINT UNSIGNED NULL,
		patient_address TEXT NULL,
		patient_disease VARCHAR(190) NULL,
		appointment_date DATE NULL,
		doctor_name VARCHAR(190) NULL,
		created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY  (id)
	) {$charset_collate};";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );
}
register_activation_hook( __FILE__, 'dab_activate' );

/**
 * The Doctor Appointment Booking widget.
 */
class DAB_Appointment_Widget extends WP_Widget {

	/**
	 * Register widget with WordPress.
	 */
	public function __construct() {
		parent::__construct(
			'dab_appointment_widget',
			__( 'Doctor Appointment Booking', 'doctor-appointment-booking' ),
			array(
				'description' => __( 'Display a doctor appointment booking form.', 'doctor-appointment-booking' ),
			)
		);
	}

	/**
	 * Front-end display of the widget.
	 *
	 * @param array $args     Widget arguments.
	 * @param array $instance Saved values from database.
	 */
	public function widget( $args, $instance ) {
		$title = ! empty( $instance['title'] )
			? $instance['title']
			: __( 'Book an Appointment', 'doctor-appointment-booking' );
		$title = apply_filters( 'widget_title', $title, $instance, $this->id_base );

		$doctors = array();
		if ( ! empty( $instance['doctors'] ) ) {
			$doctors = array_filter( array_map( 'trim', explode( "\n", $instance['doctors'] ) ) );
		}

		echo wp_kses_post( $args['before_widget'] );

		if ( $title ) {
			echo wp_kses_post( $args['before_title'] . $title . $args['after_title'] );
		}

		dab_render_form( $doctors );

		echo wp_kses_post( $args['after_widget'] );
	}

	/**
	 * Back-end widget form (Appearance -> Widgets).
	 *
	 * @param array $instance Previously saved values from database.
	 */
	public function form( $instance ) {
		$title   = isset( $instance['title'] ) ? $instance['title'] : __( 'Book an Appointment', 'doctor-appointment-booking' );
		$doctors = isset( $instance['doctors'] ) ? $instance['doctors'] : '';
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>">
				<?php esc_html_e( 'Title:', 'doctor-appointment-booking' ); ?>
			</label>
			<input
				class="widefat"
				id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"
				name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>"
				type="text"
				value="<?php echo esc_attr( $title ); ?>" />
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'doctors' ) ); ?>">
				<?php esc_html_e( 'Doctors (one per line):', 'doctor-appointment-booking' ); ?>
			</label>
			<textarea
				class="widefat"
				rows="4"
				id="<?php echo esc_attr( $this->get_field_id( 'doctors' ) ); ?>"
				name="<?php echo esc_attr( $this->get_field_name( 'doctors' ) ); ?>"><?php echo esc_textarea( $doctors ); ?></textarea>
			<small><?php esc_html_e( 'Leave blank to show a free-text Doctor name field.', 'doctor-appointment-booking' ); ?></small>
		</p>
		<?php
	}

	/**
	 * Sanitize widget form values as they are saved.
	 *
	 * @param array $new_instance Values just sent to be saved.
	 * @param array $old_instance Previously saved values from database.
	 * @return array Updated safe values to be saved.
	 */
	public function update( $new_instance, $old_instance ) {
		$instance            = array();
		$instance['title']   = ( ! empty( $new_instance['title'] ) ) ? sanitize_text_field( $new_instance['title'] ) : '';
		$instance['doctors'] = ( ! empty( $new_instance['doctors'] ) ) ? sanitize_textarea_field( $new_instance['doctors'] ) : '';

		return $instance;
	}
}

/**
 * Register the widget.
 */
function dab_register_widget() {
	register_widget( 'DAB_Appointment_Widget' );
}
add_action( 'widgets_init', 'dab_register_widget' );

/**
 * Render the appointment booking form.
 *
 * @param array $doctors Optional list of doctor names for the dropdown.
 */
function dab_render_form( $doctors = array() ) {
	$notice = dab_get_notice();
	?>
	<div class="dab-appointment-form-wrap">
		<?php if ( $notice ) : ?>
			<div class="dab-notice dab-notice-<?php echo esc_attr( $notice['type'] ); ?>">
				<?php echo esc_html( $notice['message'] ); ?>
			</div>
		<?php endif; ?>

		<form class="dab-appointment-form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
			<input type="hidden" name="action" value="dab_submit_appointment" />
			<?php wp_nonce_field( 'dab_submit_appointment', 'dab_nonce' ); ?>

			<p>
				<label for="dab_patient_name"><?php esc_html_e( 'Patient Name', 'doctor-appointment-booking' ); ?> <span class="dab-required">*</span></label>
				<input type="text" id="dab_patient_name" name="dab_patient_name" required />
			</p>
			<p>
				<label for="dab_patient_age"><?php esc_html_e( 'Patient Age', 'doctor-appointment-booking' ); ?></label>
				<input type="number" id="dab_patient_age" name="dab_patient_age" min="0" max="150" />
			</p>
			<p>
				<label for="dab_patient_address"><?php esc_html_e( 'Patient Address', 'doctor-appointment-booking' ); ?></label>
				<textarea id="dab_patient_address" name="dab_patient_address" rows="2"></textarea>
			</p>
			<p>
				<label for="dab_patient_disease"><?php esc_html_e( 'Patient Disease', 'doctor-appointment-booking' ); ?></label>
				<input type="text" id="dab_patient_disease" name="dab_patient_disease" />
			</p>
			<p>
				<label for="dab_appointment_date"><?php esc_html_e( 'Patient Appointment Date', 'doctor-appointment-booking' ); ?></label>
				<input type="date" id="dab_appointment_date" name="dab_appointment_date" />
			</p>
			<p>
				<label for="dab_doctor_name"><?php esc_html_e( 'Doctor Name', 'doctor-appointment-booking' ); ?></label>
				<?php if ( ! empty( $doctors ) ) : ?>
					<select id="dab_doctor_name" name="dab_doctor_name">
						<option value=""><?php esc_html_e( '-- Select Doctor --', 'doctor-appointment-booking' ); ?></option>
						<?php foreach ( $doctors as $doctor ) : ?>
							<option value="<?php echo esc_attr( $doctor ); ?>"><?php echo esc_html( $doctor ); ?></option>
						<?php endforeach; ?>
					</select>
				<?php else : ?>
					<input type="text" id="dab_doctor_name" name="dab_doctor_name" />
				<?php endif; ?>
			</p>
			<p>
				<button type="submit" class="dab-submit"><?php esc_html_e( 'Book Appointment', 'doctor-appointment-booking' ); ?></button>
			</p>
		</form>
	</div>
	<?php
}

/**
 * Handle the appointment form submission.
 */
function dab_handle_submission() {
	if ( ! isset( $_POST['dab_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dab_nonce'] ) ), 'dab_submit_appointment' ) ) {
		dab_redirect_with_notice( 'error', __( 'Security check failed. Please try again.', 'doctor-appointment-booking' ) );
	}

	$patient_name = isset( $_POST['dab_patient_name'] ) ? sanitize_text_field( wp_unslash( $_POST['dab_patient_name'] ) ) : '';

	if ( '' === $patient_name ) {
		dab_redirect_with_notice( 'error', __( 'Patient name is required.', 'doctor-appointment-booking' ) );
	}

	$patient_age      = isset( $_POST['dab_patient_age'] ) && '' !== $_POST['dab_patient_age'] ? absint( $_POST['dab_patient_age'] ) : null;
	$patient_address  = isset( $_POST['dab_patient_address'] ) ? sanitize_textarea_field( wp_unslash( $_POST['dab_patient_address'] ) ) : '';
	$patient_disease  = isset( $_POST['dab_patient_disease'] ) ? sanitize_text_field( wp_unslash( $_POST['dab_patient_disease'] ) ) : '';
	$appointment_date = isset( $_POST['dab_appointment_date'] ) ? sanitize_text_field( wp_unslash( $_POST['dab_appointment_date'] ) ) : '';
	$doctor_name      = isset( $_POST['dab_doctor_name'] ) ? sanitize_text_field( wp_unslash( $_POST['dab_doctor_name'] ) ) : '';

	// Validate date format (YYYY-MM-DD) if provided.
	if ( '' !== $appointment_date && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $appointment_date ) ) {
		$appointment_date = '';
	}

	global $wpdb;
	$table_name = $wpdb->prefix . DAB_TABLE;

	$inserted = $wpdb->insert(
		$table_name,
		array(
			'patient_name'     => $patient_name,
			'patient_age'      => $patient_age,
			'patient_address'  => $patient_address,
			'patient_disease'  => $patient_disease,
			'appointment_date' => '' !== $appointment_date ? $appointment_date : null,
			'doctor_name'      => $doctor_name,
			'created_at'       => current_time( 'mysql' ),
		),
		array( '%s', '%d', '%s', '%s', '%s', '%s', '%s' )
	);

	if ( false === $inserted ) {
		dab_redirect_with_notice( 'error', __( 'Could not save your appointment. Please try again.', 'doctor-appointment-booking' ) );
	}

	dab_redirect_with_notice( 'success', __( 'Your appointment has been booked successfully.', 'doctor-appointment-booking' ) );
}
add_action( 'admin_post_nopriv_dab_submit_appointment', 'dab_handle_submission' );
add_action( 'admin_post_dab_submit_appointment', 'dab_handle_submission' );

/**
 * Redirect back to the referring page with a status notice.
 *
 * @param string $type    Notice type (success|error).
 * @param string $message Notice message.
 */
function dab_redirect_with_notice( $type, $message ) {
	$referer = wp_get_referer();
	if ( ! $referer ) {
		$referer = home_url( '/' );
	}

	$redirect = add_query_arg(
		array(
			'dab_status'  => rawurlencode( $type ),
			'dab_message' => rawurlencode( $message ),
		),
		$referer
	);

	wp_safe_redirect( $redirect );
	exit;
}

/**
 * Read a status notice from the query string, if present.
 *
 * @return array|null Notice data with 'type' and 'message', or null.
 */
function dab_get_notice() {
	if ( empty( $_GET['dab_status'] ) || empty( $_GET['dab_message'] ) ) {
		return null;
	}

	$type = sanitize_text_field( wp_unslash( $_GET['dab_status'] ) );
	if ( ! in_array( $type, array( 'success', 'error' ), true ) ) {
		$type = 'success';
	}

	return array(
		'type'    => $type,
		'message' => sanitize_text_field( wp_unslash( $_GET['dab_message'] ) ),
	);
}

/**
 * Minimal front-end styles for the form.
 */
function dab_enqueue_styles() {
	$css = '
	.dab-appointment-form-wrap label { display:block; font-weight:600; margin-bottom:4px; }
	.dab-appointment-form-wrap input,
	.dab-appointment-form-wrap textarea,
	.dab-appointment-form-wrap select { width:100%; box-sizing:border-box; margin-bottom:10px; }
	.dab-appointment-form-wrap .dab-required { color:#c00; }
	.dab-appointment-form-wrap .dab-submit { cursor:pointer; }
	.dab-notice { padding:8px 12px; margin-bottom:12px; border-radius:4px; }
	.dab-notice-success { background:#e6f4ea; color:#1e7e34; border:1px solid #b7dfc1; }
	.dab-notice-error { background:#fdecea; color:#b02a37; border:1px solid #f5c2c7; }
	';
	wp_register_style( 'dab-styles', false, array(), DAB_VERSION );
	wp_enqueue_style( 'dab-styles' );
	wp_add_inline_style( 'dab-styles', $css );
}
add_action( 'wp_enqueue_scripts', 'dab_enqueue_styles' );

/**
 * Admin menu to view submitted appointments.
 */
function dab_admin_menu() {
	add_menu_page(
		__( 'Appointments', 'doctor-appointment-booking' ),
		__( 'Appointments', 'doctor-appointment-booking' ),
		'manage_options',
		'dab-appointments',
		'dab_render_admin_page',
		'dashicons-calendar-alt',
		26
	);
}
add_action( 'admin_menu', 'dab_admin_menu' );

/**
 * Render the admin appointments list page.
 */
function dab_render_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	global $wpdb;
	$table_name = $wpdb->prefix . DAB_TABLE;
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$rows = $wpdb->get_results( "SELECT * FROM {$table_name} ORDER BY created_at DESC", ARRAY_A );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Doctor Appointments', 'doctor-appointment-booking' ); ?></h1>
		<table class="widefat fixed striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Patient Name', 'doctor-appointment-booking' ); ?></th>
					<th><?php esc_html_e( 'Age', 'doctor-appointment-booking' ); ?></th>
					<th><?php esc_html_e( 'Address', 'doctor-appointment-booking' ); ?></th>
					<th><?php esc_html_e( 'Disease', 'doctor-appointment-booking' ); ?></th>
					<th><?php esc_html_e( 'Appointment Date', 'doctor-appointment-booking' ); ?></th>
					<th><?php esc_html_e( 'Doctor', 'doctor-appointment-booking' ); ?></th>
					<th><?php esc_html_e( 'Submitted', 'doctor-appointment-booking' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $rows ) ) : ?>
					<tr><td colspan="7"><?php esc_html_e( 'No appointments yet.', 'doctor-appointment-booking' ); ?></td></tr>
				<?php else : ?>
					<?php foreach ( $rows as $row ) : ?>
						<tr>
							<td><?php echo esc_html( $row['patient_name'] ); ?></td>
							<td><?php echo esc_html( $row['patient_age'] ); ?></td>
							<td><?php echo esc_html( $row['patient_address'] ); ?></td>
							<td><?php echo esc_html( $row['patient_disease'] ); ?></td>
							<td><?php echo esc_html( $row['appointment_date'] ); ?></td>
							<td><?php echo esc_html( $row['doctor_name'] ); ?></td>
							<td><?php echo esc_html( $row['created_at'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
	<?php
}
