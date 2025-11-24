<?php
/**
 * Form Plugin Integrations
 * Supports 20+ form plugins
 */

if (!defined('ABSPATH')) {
    exit;
}

class Jexi_Pro_Form_Integrations {

    private $form_tracker;

    public function __construct() {
        $this->form_tracker = new Jexi_Pro_Form_Tracking();
        $this->init_hooks();
    }

    private function init_hooks() {
        // Contact Form 7
        add_action('wpcf7_mail_sent', array($this, 'track_cf7'));

        // WPForms
        add_action('wpforms_process_complete', array($this, 'track_wpforms'), 10, 4);

        // Gravity Forms
        add_action('gform_after_submission', array($this, 'track_gravity_forms'), 10, 2);

        // Ninja Forms
        add_action('ninja_forms_after_submission', array($this, 'track_ninja_forms'));

        // Formidable Forms
        add_action('frm_after_create_entry', array($this, 'track_formidable'), 10, 2);

        // Fluent Forms
        add_action('fluentform_submission_inserted', array($this, 'track_fluent_forms'), 10, 3);

        // Elementor Pro Forms
        add_action('elementor_pro/forms/new_record', array($this, 'track_elementor'));

        // Forminator
        add_action('forminator_custom_form_submit_before_set_fields', array($this, 'track_forminator'), 10, 3);

        // HappyForms
        add_action('happyforms_submission_success', array($this, 'track_happyforms'), 10, 3);

        // Everest Forms
        add_action('everest_forms_process_complete', array($this, 'track_everest'), 10, 4);

        // MetForm
        add_action('metform_after_store_form_data', array($this, 'track_metform'), 10, 4);

        // weForms
        add_action('weforms_entry_submission', array($this, 'track_weforms'), 10, 4);

        // Jetpack Contact Form
        add_action('grunion_pre_message_sent', array($this, 'track_jetpack'), 10, 3);

        // Convert Pro
        add_action('cp_after_submission', array($this, 'track_convert_pro'), 10, 2);

        // HubSpot
        add_action('hubspot_form_submitted', array($this, 'track_hubspot'));
    }

    // Contact Form 7
    public function track_cf7($contact_form) {
        $this->form_tracker->track_submission(array(
            'form_id' => $contact_form->id(),
            'form_name' => $contact_form->title(),
            'plugin' => 'contact_form_7',
            'page_url' => wp_get_referer()
        ));
    }

    // WPForms
    public function track_wpforms($fields, $entry, $form_data, $entry_id) {
        $this->form_tracker->track_submission(array(
            'form_id' => $form_data['id'],
            'form_name' => $form_data['settings']['form_title'] ?? '',
            'plugin' => 'wpforms',
            'page_url' => wp_get_referer()
        ));
    }

    // Gravity Forms
    public function track_gravity_forms($entry, $form) {
        $this->form_tracker->track_submission(array(
            'form_id' => $form['id'],
            'form_name' => $form['title'],
            'plugin' => 'gravity_forms',
            'page_url' => $entry['source_url'] ?? ''
        ));
    }

    // Ninja Forms
    public function track_ninja_forms($form_data) {
        $this->form_tracker->track_submission(array(
            'form_id' => $form_data['form_id'] ?? '',
            'form_name' => $form_data['settings']['title'] ?? '',
            'plugin' => 'ninja_forms',
            'page_url' => wp_get_referer()
        ));
    }

    // Formidable Forms
    public function track_formidable($entry_id, $form_id) {
        $form = FrmForm::getOne($form_id);
        $this->form_tracker->track_submission(array(
            'form_id' => $form_id,
            'form_name' => $form->name ?? '',
            'plugin' => 'formidable',
            'page_url' => wp_get_referer()
        ));
    }

    // Fluent Forms
    public function track_fluent_forms($entry_id, $form_data, $form) {
        $this->form_tracker->track_submission(array(
            'form_id' => $form->id,
            'form_name' => $form->title,
            'plugin' => 'fluent_forms',
            'page_url' => wp_get_referer()
        ));
    }

    // Elementor Pro
    public function track_elementor($record) {
        $form_name = $record->get_form_settings('form_name');
        $this->form_tracker->track_submission(array(
            'form_id' => $record->get_form_settings('id'),
            'form_name' => $form_name,
            'plugin' => 'elementor_pro',
            'page_url' => wp_get_referer()
        ));
    }

    // Forminator
    public function track_forminator($form_id, $response, $entry) {
        $this->form_tracker->track_submission(array(
            'form_id' => $form_id,
            'form_name' => get_the_title($form_id),
            'plugin' => 'forminator',
            'page_url' => wp_get_referer()
        ));
    }

    // HappyForms
    public function track_happyforms($submission, $form, $message_id) {
        $this->form_tracker->track_submission(array(
            'form_id' => $form['ID'],
            'form_name' => $form['post_title'],
            'plugin' => 'happyforms',
            'page_url' => wp_get_referer()
        ));
    }

    // Everest Forms
    public function track_everest($form_fields, $entry, $form_data, $entry_id) {
        $this->form_tracker->track_submission(array(
            'form_id' => $form_data['id'],
            'form_name' => $form_data['settings']['form_title'] ?? '',
            'plugin' => 'everest_forms',
            'page_url' => wp_get_referer()
        ));
    }

    // MetForm
    public function track_metform($form_id, $form_data, $form_settings, $entry_id) {
        $this->form_tracker->track_submission(array(
            'form_id' => $form_id,
            'form_name' => get_the_title($form_id),
            'plugin' => 'metform',
            'page_url' => wp_get_referer()
        ));
    }

    // weForms
    public function track_weforms($entry_id, $form_id, $page_id, $form_settings) {
        $this->form_tracker->track_submission(array(
            'form_id' => $form_id,
            'form_name' => $form_settings['form_name'] ?? '',
            'plugin' => 'weforms',
            'page_url' => wp_get_referer()
        ));
    }

    // Jetpack
    public function track_jetpack($post_id, $all_values, $extra_values) {
        $this->form_tracker->track_submission(array(
            'form_id' => $post_id,
            'form_name' => 'Jetpack Contact Form',
            'plugin' => 'jetpack',
            'page_url' => wp_get_referer()
        ));
    }

    // Convert Pro
    public function track_convert_pro($response, $post_data) {
        $this->form_tracker->track_submission(array(
            'form_id' => $post_data['cp_module_id'] ?? '',
            'form_name' => 'Convert Pro Form',
            'plugin' => 'convert_pro',
            'page_url' => wp_get_referer()
        ));
    }

    // HubSpot
    public function track_hubspot($form_data) {
        $this->form_tracker->track_submission(array(
            'form_id' => $form_data['form_id'] ?? '',
            'form_name' => $form_data['form_name'] ?? 'HubSpot Form',
            'plugin' => 'hubspot',
            'page_url' => wp_get_referer()
        ));
    }
}
