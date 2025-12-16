<?php
/**
 * Registering WordPress shortcode for the plugin.
 *
 * @since 2.12.15
 * @package SIMPLEFORM
 */

namespace SIMPLEFORM;

// If direct access than exit the file.
defined( 'ABSPATH' ) || exit;

/**
 * Responsible for registering shortcode.
 *
 * @since 2.12.15
 * @package SIMPLEFORM
 */
class Shortcode {

	/**
	 * Class constructor.
	 *
	 * @since 2.12.15
	 */
	public function __construct() {
		add_shortcode( 'simple_form', [ $this, 'shortcode' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_scripts' ] );
	}

	/**
	 * Generate table html straight.
	 *
	 * @param  array $atts The shortcode attributes.
	 * @return HTML
	 */
	public function shortcode( $atts ) {
		if ( defined( 'ELEMENTOR_VERSION' ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			return $this->table_shortcode( $atts );
		} else {
			return $this->table_shortcode( $atts );
		}
	}

	/**
	 * Generate table edit link.
	 *
	 * @param  array $atts The shortcode attributes.
	 * @return null|HTML
	 */
	public function table_shortcode( $atts ) {

		$atts = shortcode_atts(
			array(
				'id' => null,
				'theme' => null,
			),
			$atts,
			'simple_form'
		);
	
		$output = '';
		$shortcodeID = isset($atts['id']) ? absint($atts['id']) : null;
	
		if ( null === $shortcodeID || ! SIMPLEFORM()->database->table->get($shortcodeID) ) {
			// Shortcode ID not found or table cannot be loaded.
			return '<h5><b>' . __( 'Form may be deleted or can\'t be loaded.', 'simpleform' ) . '</b></h5><br>';
		}
	
		$form_id = 'simple_form_' . uniqid();
	
		if ( null !== $shortcodeID ) {
			$form_data = SIMPLEFORM()->database->table->get($shortcodeID);
			$btn_name = isset($form_data['btn_name']) && !empty($form_data['btn_name']) ? $form_data['btn_name'] : esc_html__('Submit', 'simpleform');
			$markup_id = 'markup_' . esc_attr($form_id);
	
			if ( null !== $form_data && isset($form_data['id']) ) {
				$this->enqueue_scripts( $markup_id );
				$get_settings = SIMPLEFORM()->database->table->get_settings();
				$formtheme = !empty($atts['theme']) 
					? $atts['theme'] 
					: (!empty($get_settings['selectedTheme']) ? $get_settings['selectedTheme'] : 'theme-0');
	
				$site_key = SIMPLEFORM()->database->table->turnstileget( 'siteKey' );
	
				$output .= '<div class="simple_form_container ' . esc_attr($form_id) . '" data-form-theme="' . esc_attr($formtheme) . '" data-form-id="' . esc_attr($shortcodeID) . '" data-nonce="' . esc_attr(wp_create_nonce('simpleform_sheet_nonce_action')) . '" data-cf7="false">';
				$output .= '<form class="simple_form" data-form-id="' . esc_attr($shortcodeID) . '" data-form-theme="' . esc_attr($formtheme) . '" data-nonce="' . esc_attr(wp_create_nonce('simpleform_sheet_nonce_action')) . '">';
				$output .= '<div class="simple_form_content">';
	
				// Check if form has captcha to add disable class - no other use.
				$has_captcha = 'false';
				$btnaccess = 'true';
				if ( ! empty($form_data['form_fields']) ) {
					$form_fields = json_decode($form_data['form_fields'], true);
					
					foreach ( $form_fields as $row ) {
						if (isset($row['fields']) && is_array($row['fields'])) {
							foreach ( $row['fields'] as $field ) {
								if ( isset($field['type']) && 'cloudflare' === $field['type'] && isset($field['sitekey']) && $field['sitekey'] === $site_key ) {
									$has_captcha = true;
									$btnaccess = isset($field['btnaccess']) ? $field['btnaccess'] : 'true';
									$theme = isset($field['theme']) ? $field['theme'] : 'auto';
									break 2; // Break both loops
								}
							}
						}
					}
				}
				// END 

				// Add a loader that shows while the form is loading
				$output .= '<div class="simple_form_page_loader" style="text-align: center; margin: 20px 0;"><div class="spinner"></div><p>Loading form...</p></div>';
	
				$output .= '<div class="ui segment simple_form_loader" id="' . esc_attr($markup_id) . '"></div>';
				$output .= '<br>';

				$captcha_disabled = ($has_captcha && 'false' === $btnaccess);

				$button_class = 'submit-button sf-form-submit ' . esc_attr($formtheme);
				
				if ($captcha_disabled) {
					$button_class .= ' captcha-disabled-button_'. esc_attr($markup_id);
				}
	
				// Hide the submit button initially.
				$output .= '<button type="button" class="' . esc_attr($button_class) . '" style="display: none;">' . esc_html($btn_name) . '</button>';

				if ( $has_captcha && 'false' === $btnaccess ) {
					$output .= '<style>
						button.sf-form-submit.captcha-disabled-button_' . esc_js($markup_id) . ' {
							pointer-events: none;
							opacity: .5;
						}
					</style>';
				}
	
				$output .= '</div></form></div>';
				
				$output .= '<br><br>';
	
				//CSS form spinner
				$output .= '<style>
					.simple_form_page_loader .spinner {
						border: 4px solid rgba(0, 0, 0, 0.1);
						width: 36px;
						height: 36px;
						border-radius: 50%;
						border-left-color: #09f;
						margin: 0 auto;
						animation: spin 1s linear infinite;
					}
					@keyframes spin {
						0% { transform: rotate(0deg); }
						100% { transform: rotate(360deg); }
					}
				</style>';
	
				// Pass the unique markup identifier and add JavaScript to show the button after form loads
				$output .= '<script type="text/javascript">
					var markupId = "' . esc_js($markup_id) . '";
					
					// Add event listener for when the form content loads
					document.addEventListener("DOMContentLoaded", function() {
						// Create a MutationObserver to watch for changes in the form
						var formObserver = new MutationObserver(function(mutations) {
							// Check if form has loaded (no longer empty)
							var formContent = document.getElementById("' . esc_js($markup_id) . '");
							if (formContent && formContent.innerHTML.trim() !== "") {
								// Form has loaded, hide loader and show button
								var container = document.querySelector(".' . esc_js($form_id) . '");
								if (container) {
									var loader = container.querySelector(".simple_form_page_loader");
									var button = container.querySelector(".sf-form-submit");
									
									if (loader) {
										loader.style.display = "none";
									}
									if (button) {
										button.style.display = "block";
									}
									
									// Disconnect the observer as we no longer need it
									formObserver.disconnect();
								}
							}
						});
						
						// Start observing the form container
						var formElement = document.getElementById("' . esc_js($markup_id) . '");
						if (formElement) {
							formObserver.observe(formElement, { childList: true, subtree: true });
						}
					});
				</script>';
			}
		}
	
		return $output;
	}
	

	/**
	 * Enqueue turnstile files.
	 *
	 * @param  mixed $markup_id The markup_id id.
	 * @since 2.12.15
	 */
	public function enqueue_scripts($markup_id) {
		// Register Cloudflare Turnstile script
		wp_register_script(
			'simpleform-turnstile-api',
			'//challenges.cloudflare.com/turnstile/v0/api.js',
			[],
			null,
			true
		);
		
		// Enqueue the Turnstile API script
		wp_enqueue_script('simpleform-turnstile-api');
		
		// Define our custom integration script
		$script = '
		document.addEventListener("DOMContentLoaded", function() {
			// Function to render Turnstile in a specific container
			function renderTurnstileInContainer(container) {
				// Skip if already rendered
				if (container.querySelector("iframe") || container.getAttribute("data-turnstile-rendered") === "true") {
					return;
				}
				
				// Mark as being processed to prevent duplicate rendering
				container.setAttribute("data-turnstile-rendered", "processing");
				
				// console.log("Rendering Turnstile in container:", container.id || "unnamed container");
				
				try {
					if (typeof turnstile === "undefined") {
						// console.log("Turnstile not loaded yet, will retry");
						setTimeout(function() {
							renderTurnstileInContainer(container);
						}, 500);
						return;
					}
					
					var siteKey = container.getAttribute("data-sitekey") || "' . esc_attr(SIMPLEFORM()->database->table->turnstileget("siteKey")) . '";
					var theme = container.getAttribute("data-theme") || "auto";
					
					turnstile.render(container, {
						sitekey: siteKey,
						theme: theme,
						callback: function(token) {
							// console.log("Turnstile validated");
							// Find the closest submit button in this form container
							var formContainer = container.closest(".simple_form_container");
							if (formContainer) {
								var submitButton = formContainer.querySelector("button.sf-form-submit");
								if (submitButton) {
									submitButton.style.pointerEvents = "auto";
									submitButton.style.opacity = "1";
									// console.log("Submit button activated");
								}
							}
							
							// Mark as successfully rendered
							container.setAttribute("data-turnstile-rendered", "true");
						}
					});
				} catch (error) {
					console.error("Error rendering Turnstile:", error);
					// Reset the rendered flag so we can try again
					container.setAttribute("data-turnstile-rendered", "false");
				}
			}
			
			// Initialize all Turnstile containers in a form
			function initTurnstileInForm(formContainer) {
				var turnstileContainers = formContainer.querySelectorAll(".sf-turnstile-container");
				// console.log("Found " + turnstileContainers.length + " Turnstile containers in form");
				
				turnstileContainers.forEach(function(container) {
					renderTurnstileInContainer(container);
				});
			}
			
			// Process all forms on the page
			function processAllForms() {
				document.querySelectorAll(".simple_form_container").forEach(function(formContainer) {
					// Check if the form content is loaded
					var formLoader = formContainer.querySelector(".simple_form_loader");
					if (formLoader && formLoader.innerHTML.trim() !== "") {
						// console.log("Form content loaded, initializing Turnstile");
						initTurnstileInForm(formContainer);
					}
				});
			}
			
			// Initial processing
			processAllForms();
			
			// Set up observers for each form to detect when content loads
			document.querySelectorAll(".simple_form_container").forEach(function(formContainer) {
				var formLoader = formContainer.querySelector(".simple_form_loader");
				if (formLoader && formLoader.innerHTML.trim() === "") {
					var observer = new MutationObserver(function(mutations) {
						for (let mutation of mutations) {
							if (mutation.type === "childList" && formLoader.innerHTML.trim() !== "") {
								// console.log("Form content dynamically loaded");
								initTurnstileInForm(formContainer);
								observer.disconnect();
								break;
							}
						}
					});
					
					observer.observe(formLoader, { childList: true, subtree: true });
				}
			});
		});';
		
		// Add our integration script
		wp_register_script('simpleform-turnstile-integration', false);
		wp_enqueue_script('simpleform-turnstile-integration');
		wp_add_inline_script('simpleform-turnstile-integration', $script);
	}

}
