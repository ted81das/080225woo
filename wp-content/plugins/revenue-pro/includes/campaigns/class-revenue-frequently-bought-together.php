<?php

namespace RevenuePro;

use Revenue;

/**
 * RevenueX Campaign: Frequently Bought Together
 *
 * This class implements the logic for the "Frequently Bought Together" campaign, where products are
 * displayed together if the user buys one product and is eligible for discounts or special offers.
 *
 * @hooked on init
 */
class Revenue_Frequently_Bought_Together {
	use Revenue\SingletonTrait;

	/**
	 * Array of campaigns.
	 *
	 * @var array
	 */
	public $campaigns = array();

	/**
	 * The current position of the campaign for display.
	 *
	 * @var string
	 */
	public $current_position = '';

	/**
	 * Type of campaign - "frequently_bought_together".
	 *
	 * @var string
	 */
	public $campaign_type = 'frequently_bought_together';

	/**
	 * Initialize the campaign by hooking into WooCommerce actions and filters.
	 *
	 * @return void
	 */
	public function init() {
		add_action( "revenue_campaign_{$this->campaign_type}_before_calculate_cart_totals", array( $this, 'set_price_on_cart' ), 10, 2 );
		add_filter( "revenue_campaign_{$this->campaign_type}_cart_item_price", array( $this, 'cart_item_price' ), 9999, 2 );
	}

	/**
	 * Set the price of an item in the cart based on the "Frequently Bought Together" offers.
	 *
	 * @param array $cart_item The cart item data.
	 * @param int   $campaign_id The campaign ID.
	 *
	 * @return void
	 */
	public function set_price_on_cart( $cart_item, $campaign_id ) {
		$campaign_id   = intval( $cart_item['revx_campaign_id'] );
		$offers        = revenue()->get_campaign_meta( $campaign_id, 'offers', true );
		$product_id    = $cart_item['variation_id'] ? $cart_item['variation_id'] : $cart_item['product_id'];
		$cart_quantity = $cart_item['quantity'];

		if ( $this->is_eligible_for_discount( $cart_item, $campaign_id ) ) {

			$regular_price = $cart_item['data']->get_regular_price('edit');
			$offered_price = $regular_price;

			if ( is_array( $offers ) ) {
				$offer_type  = '';
				$offer_value = '';

				foreach ( $offers as $offer ) {

					$offered_products = $offer['products'];

					if ( in_array( $product_id, $offered_products ) && $offer['quantity'] <= $cart_quantity ) {
						$offer_type  = isset( $offer['type'] ) ? $offer['type'] : '';
						$offer_value = isset( $offer['value'] ) ? $offer['value'] : '';
					}
				}

				if ( $offer_type && ( $offer_value || $offer_type == 'free' ) ) {
					$regular_price = $cart_item['data']->get_regular_price('edit');
					$offered_price = revenue()->calculate_campaign_offered_price( $offer_type, $offer_value, $regular_price );
				}
			}

			$offered_price = apply_filters( 'revenue_campaign_frequently_bought_together_price', $offered_price, $product_id );
			$cart_item['data']->set_price( $offered_price );
		}
	}

	/**
	 * Get the discounted price for a cart item based on the "Frequently Bought Together" offers.
	 *
	 * @param array $cart_item The cart item data.
	 *
	 * @return float The discounted price.
	 */
	public function get_discounted_price( $cart_item ) {
		$campaign_id   = intval( $cart_item['revx_campaign_id'] );
		$offers        = revenue()->get_campaign_meta( $campaign_id, 'offers', true );
		$product_id    = $cart_item['variation_id'] ? $cart_item['variation_id'] : $cart_item['product_id'];
		$cart_quantity = $cart_item['quantity'];

		$regular_price = $cart_item['data']->get_price( 'edit' );
		$offered_price = $regular_price;

		if ( $this->is_eligible_for_discount( $cart_item, $campaign_id ) ) {

			if ( is_array( $offers ) ) {
				$offer_type  = '';
				$offer_value = '';

				foreach ( $offers as $offer ) {

					$offered_products = $offer['products'];

					if ( in_array( $product_id, $offered_products ) && $offer['quantity'] <= $cart_quantity ) {
						$offer_type  = isset( $offer['type'] ) ? $offer['type'] : '';
						$offer_value = isset( $offer['value'] ) ? $offer['value'] : '';
					}
				}

				if ( $offer_type && ( $offer_value || $offer_type == 'free' ) ) {
					$regular_price = $cart_item['data']->get_regular_price();
					$offered_price = revenue()->calculate_campaign_offered_price( $offer_type, $offer_value, $regular_price );
				}
			}

			$offered_price = apply_filters( 'revenue_campaign_frequently_bought_together_price', $offered_price, $product_id );
			return $offered_price;
		}
	}

	/**
	 * Modify the cart item price display with discounts applied through "Frequently Bought Together".
	 *
	 * @param string $subtotal The original subtotal.
	 * @param array  $cart_item The cart item data.
	 *
	 * @return string The modified subtotal with discounts.
	 */
	public function cart_item_price( $subtotal, $cart_item ) {
		if ( isset( $cart_item['revx_campaign_id'], $cart_item['revx_campaign_type'] ) && $this->is_eligible_for_discount( $cart_item, $cart_item['revx_campaign_id'] ) ) {
			$subtotal = $this->get_discounted_price( $cart_item );

			if ( $cart_item['data']->get_regular_price() != $subtotal ) {
				return '<del>' . wc_price( $cart_item['data']->get_regular_price() ) . '</del> ' . wc_price( $subtotal );
			}
			$subtotal = wc_price( $subtotal );
		}
		return $subtotal;
	}

	/**
	 * Check if the cart item is eligible for a discount based on the "Frequently Bought Together" campaign.
	 *
	 * @param array $cart_item The cart item data.
	 * @param int   $campaign_id The campaign ID.
	 *
	 * @return bool True if eligible, false otherwise.
	 */
	public function is_eligible_for_discount( $cart_item, $campaign_id ) {

		$is_required_trigger_product = revenue()->get_campaign_meta( $campaign_id, 'fbt_is_trigger_product_required', true );

		if ( 'yes' != $is_required_trigger_product ) {
			return true;
		}

		$required_product = revenue()->get_var( $cart_item['revx_fbt_required_product'] ) ?? 0;
		$cart_product_ids = revenue()->get_cart_product_ids();

		$contains_all_required = in_array( $required_product, $cart_product_ids );

		return $contains_all_required;
	}

	/**
	 * Display the campaigns in the page view.
	 *
	 * @param array $campaigns The campaigns to be displayed.
	 * @param array $data Optional data for customizing the display.
	 *
	 * @return void
	 */
	public function output_inpage_views( $campaigns, $data = array() ) {
		foreach ( $campaigns as $campaign ) {
			$this->campaigns['inpage'][ $data['position'] ][] = $campaign;

			$this->current_position = $data['position'];

			$this->render_views( $data );
		}
	}

	/**
	 * Display the campaigns in the popup view.
	 *
	 * @param array $campaigns The campaigns to be displayed.
	 * @param array $data Optional data for customizing the display.
	 *
	 * @return void
	 */
	public function output_popup_views( $campaigns, $data = array() ) {
		foreach ( $campaigns as $campaign ) {
			$this->campaigns['popup'][] = $campaign;
			$this->render_views( $data );
		}
	}

	/**
	 * Display the campaigns in the floating view.
	 *
	 * @param array $campaigns The campaigns to be displayed.
	 * @param array $data Optional data for customizing the display.
	 *
	 * @return void
	 */
	public function output_floating_views( $campaigns, $data = array() ) {
		foreach ( $campaigns as $campaign ) {
			$this->campaigns['floating'][] = $campaign;
			$this->render_views( $data );
		}
	}

	/**
	 * Render the views for displaying the campaigns.
	 *
	 * @param array $data Optional data for customizing the view rendering.
	 *
	 * @return void
	 */
	public function render_views( $data = array() ) {
		global $product;
		global $current_campaign;
		global $post;

		if ( ! defined( 'REVENUE_VER' ) || version_compare( REVENUE_VER, '1.0.2', '<' ) ) {
			return;
		}

		$data = wp_parse_args(
			$data,
			array(
				'placement' => 'product_page',
			)
		);

		if ( ! empty( $this->campaigns['inpage'][ $this->current_position ] ) ) {
			$output    = '';
			$campaigns = $this->campaigns['inpage'][ $this->current_position ];
			foreach ( $campaigns as $campaign ) {
				$current_campaign = $campaign;

				revenue()->update_campaign_impression( $campaign['id'], $post->ID );

				$file_path = REVENUE_PRO_PATH . 'includes/campaigns/views/frequently-bought-together/inpage.php';

				$file_path = apply_filters( 'revenue_campaign_view_path', $file_path, 'frequently_bought_together', 'inpage', $campaign );

				ob_start();
				if ( file_exists( $file_path ) ) {
					extract( $data );
					include $file_path;
				}

				$output .= ob_get_clean();
			}

			if ( $output ) {
				echo revenue()->kses_campaign_view( $output ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
		}

		if ( ! empty( $this->campaigns['popup'] ) ) {

			wp_enqueue_script( 'revenue-popup' );
			wp_enqueue_style( 'revenue-popup' );

			$output    = '';
			$campaigns = $this->campaigns['popup'];
			foreach ( $campaigns as $campaign ) {
				$current_campaign = $campaign;

				revenue()->update_campaign_impression( $campaign['id'], $post->ID );

				$file_path = REVENUE_PRO_PATH . 'includes/campaigns/views/frequently-bought-together/popup.php';

				$file_path = apply_filters( 'revenue_campaign_view_path', $file_path, 'frequently_bought_together', 'popup', $campaign );

				ob_start();
				if ( file_exists( $file_path ) ) {
					extract( $data );
					include $file_path;
				}

				$output .= ob_get_clean();
			}

			if ( $output ) {
				echo revenue()->kses_campaign_view( $output ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
		}

		if ( ! empty( $this->campaigns['floating'] ) ) {

			wp_enqueue_script( 'revenue-floating' );
			wp_enqueue_style( 'revenue-floating' );

			$output    = '';
			$campaigns = $this->campaigns['floating'];
			foreach ( $campaigns as $campaign ) {
				$current_campaign = $campaign;

				revenue()->update_campaign_impression( $campaign['id'], $post->ID );

				$file_path = REVENUE_PRO_PATH . 'includes/campaigns/views/frequently-bought-together/floating.php';

				$file_path = apply_filters( 'revenue_campaign_view_path', $file_path, 'frequently_bought_together', 'floating', $campaign );

				ob_start();
				if ( file_exists( $file_path ) ) {
					extract( $data );
					include $file_path;
				}

				$output .= ob_get_clean();
			}

			if ( $output ) {
				echo revenue()->kses_campaign_view( $output ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
		}
	}
}
