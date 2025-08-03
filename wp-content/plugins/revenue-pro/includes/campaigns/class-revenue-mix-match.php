<?php
namespace RevenuePro;

use Revenue;

/**
 * RevenueX Campaign: Product Mix Match
 *
 * Handles the functionality for the "Mix and Match" product campaigns.
 * This campaign allows customers to apply discounts on products when certain conditions are met
 * such as purchasing a required quantity of specific products. It also manages various output views
 * like in-page, popup, and floating views for the campaign.
 *
 * @package RevenuePro
 * @since 1.0.0
 *
 * @hooked on init
 */
class Revenue_Mix_Match {
	use Revenue\SingletonTrait;

	/**
	 * Stores the campaigns.
	 *
	 * @var array
	 */
	public $campaigns = array();

	/**
	 * Stores the current position for in-page views.
	 *
	 * @var string
	 */
	public $current_position = '';

	/**
	 * Campaign type.
	 *
	 * @var string
	 */
	public $campaign_type = 'mix_match';

	/**
	 * Initialize the campaign and register necessary actions and filters.
	 *
	 * @return void
	 */
	public function init() {
		add_action( "revenue_campaign_{$this->campaign_type}_before_calculate_cart_totals", array( $this, 'set_price_on_cart' ), 10, 2 );
		add_filter( "revenue_campaign_{$this->campaign_type}_cart_item_price", array( $this, 'cart_item_price' ), 9999, 2 );
	}

	/**
	 * Set the price of a cart item based on the applicable offers for the campaign.
	 *
	 * @param array $cart_item The cart item being processed.
	 * @param int   $campaign_id The campaign ID.
	 *
	 * @return void
	 */
	public function set_price_on_cart( $cart_item, $campaign_id ) {
		$campaign_id  = intval( $cart_item['revx_campaign_id'] );
		$offers       = revenue()->get_campaign_meta( $campaign_id, 'offers', true );
		$product_id   = $cart_item['variation_id'] ? $cart_item['variation_id'] : $cart_item['product_id'];
		$eligible_qty = $this->get_eligible_quantity( $cart_item );

		if ( $eligible_qty ) {
			$regular_price = $cart_item['data']->get_regular_price( 'edit' );
			$offered_price = $regular_price;

			if ( is_array( $offers ) ) {
				$offer_type  = '';
				$offer_value = '';

				foreach ( $offers as $offer ) {
					if ( ! isset( $offer['quantity'] ) ) {
						continue;
					}
					if ( $offer['quantity'] <= $eligible_qty ) {
						$offer_type  = $offer['type'];
						$offer_value = $offer['value'];
					}
				}

				if ( $offer_type && $offer_value ) {
					$regular_price = $cart_item['data']->get_regular_price( 'edit' );
					$offered_price = revenue()->calculate_campaign_offered_price( $offer_type, $offer_value, $regular_price );
				}
			}

			$offered_price = apply_filters( 'revenue_campaign_mix_match_price', $offered_price, $product_id );
			$cart_item['data']->set_price( $offered_price );
		}
	}

	/**
	 * Get the discounted price for a cart item based on the campaign's offers.
	 *
	 * @param array $cart_item The cart item being processed.
	 *
	 * @return float The discounted price.
	 */
	public function get_discounted_price( $cart_item ) {
		$campaign_id   = intval( $cart_item['revx_campaign_id'] );
		$offers        = revenue()->get_campaign_meta( $campaign_id, 'offers', true );
		$product_id    = $cart_item['variation_id'] ? $cart_item['variation_id'] : $cart_item['product_id'];
		$eligible_qty  = $this->get_eligible_quantity( $cart_item );
		$regular_price = $cart_item['data']->get_price( 'edit' );
		$offered_price = $regular_price;

		if ( $eligible_qty ) {
			$regular_price = $cart_item['data']->get_regular_price();
			$offered_price = $regular_price;

			if ( is_array( $offers ) ) {
				$offer_type  = '';
				$offer_value = '';

				foreach ( $offers as $offer ) {
					if ( ! isset( $offer['quantity'] ) ) {
						continue;
					}
					if ( $offer['quantity'] <= $eligible_qty ) {
						$offer_type  = $offer['type'];
						$offer_value = $offer['value'];
					}
				}

				if ( $offer_type && $offer_value ) {
					$regular_price = $cart_item['data']->get_regular_price();
					$offered_price = revenue()->calculate_campaign_offered_price( $offer_type, $offer_value, $regular_price );
				}
			}

			$offered_price = apply_filters( 'revenue_campaign_mix_match_price', $offered_price, $product_id );
		}

		return $offered_price;
	}

	/**
	 * Adjust the cart item price displayed to the customer, including the original price and the discounted price.
	 *
	 * @param string $subtotal The subtotal of the cart item.
	 * @param array  $cart_item The cart item being processed.
	 *
	 * @return string The formatted subtotal with the discount applied.
	 */
	public function cart_item_price( $subtotal, $cart_item ) {
		if ( isset( $cart_item['revx_campaign_id'], $cart_item['revx_campaign_type'] ) ) {
			$subtotal = $this->get_discounted_price( $cart_item );

			if ( $cart_item['data']->get_regular_price() != $subtotal ) {
				return '<del>' . wc_price( $cart_item['data']->get_regular_price() ) . '</del> ' . wc_price( $subtotal );
			}
			$subtotal = wc_price( $subtotal );
		}

		return $subtotal;
	}

	/**
	 * Calculate the eligible quantity of products for the campaign.
	 *
	 * @param array $cart_item The cart item being processed.
	 *
	 * @return int The number of eligible products.
	 */
	public function get_eligible_quantity( $cart_item ) {
		$count              = 0;
		$required_products  = revenue()->get_var( $cart_item['revx_required_products'] ) ?? array();
		$mix_match_products = revenue()->get_var( $cart_item['revx_mix_match_products'] ) ?? array();
		$cart_product_ids   = revenue()->get_cart_product_ids();

		$contains_all_required = ! array_diff( $required_products, $cart_product_ids );
		$mix_match_valid       = count( array_intersect( $mix_match_products, $cart_product_ids ) );

		if ( $contains_all_required && $mix_match_valid ) {
			$count = $mix_match_valid;
		}

		return $count;
	}

	/**
	 * Outputs the in-page views for the campaign.
	 *
	 * @param array $campaigns The list of campaigns.
	 * @param array $data The data to pass to the view.
	 *
	 * @return void
	 */
	public function output_inpage_views( $campaigns, $data = array() ) {
		foreach ( $campaigns as $campaign ) {
			$this->campaigns['inpage'][ $data['position'] ][] = $campaign;
			$this->current_position                           = $data['position'];
			$this->render_views( $data );
		}
	}

	/**
	 * Outputs the popup views for the campaign.
	 *
	 * @param array $campaigns The list of campaigns.
	 * @param array $data The data to pass to the view.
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
	 * Outputs the floating views for the campaign.
	 *
	 * @param array $campaigns The list of campaigns.
	 * @param array $data The data to pass to the view.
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
	 * Renders the views for the campaign (in-page, popup, or floating).
	 *
	 * @param array $data The data to pass to the view.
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

		// Rendering for inpage views.
		if ( ! empty( $this->campaigns['inpage'][ $this->current_position ] ) ) {
			$output    = '';
			$campaigns = $this->campaigns['inpage'][ $this->current_position ];
			foreach ( $campaigns as $campaign ) {
				$current_campaign = $campaign;
				revenue()->update_campaign_impression( $campaign['id'], $post->ID );

				$file_path = REVENUE_PRO_PATH . 'includes/campaigns/views/mix-match/inpage.php';
				$file_path = apply_filters( 'revenue_campaign_view_path', $file_path, 'mix_match', 'inpage', $campaign );

				ob_start();
				if ( file_exists( $file_path ) ) {
					extract( $data ); //phpcs:ignore
					include $file_path;
				}

				$output .= ob_get_clean();
			}

			if ( $output ) {
				echo revenue()->kses_campaign_view( $output ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
		}

		// Rendering for popup views.
		if ( ! empty( $this->campaigns['popup'] ) ) {
			wp_enqueue_script( 'revenue-popup' );
			wp_enqueue_style( 'revenue-popup' );

			$output    = '';
			$campaigns = $this->campaigns['popup'];
			foreach ( $campaigns as $campaign ) {
				$current_campaign = $campaign;
				revenue()->update_campaign_impression( $campaign['id'], $post->ID );

				$file_path = REVENUE_PRO_PATH . 'includes/campaigns/views/mix-match/popup.php';
				$file_path = apply_filters( 'revenue_campaign_view_path', $file_path, 'mix_match', 'popup', $campaign );

				ob_start();
				if ( file_exists( $file_path ) ) {
					extract( $data ); //phpcs:ignore
					include $file_path;
				}

				$output .= ob_get_clean();
			}

			if ( $output ) {
				echo revenue()->kses_campaign_view( $output ); //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
		}

		// Rendering for floating views.
		if ( ! empty( $this->campaigns['floating'] ) ) {
			wp_enqueue_script( 'revenue-floating' );
			wp_enqueue_style( 'revenue-floating' );

			$output    = '';
			$campaigns = $this->campaigns['floating'];
			foreach ( $campaigns as $campaign ) {
				$current_campaign = $campaign;
				revenue()->update_campaign_impression( $campaign['id'], $post->ID );

				$file_path = REVENUE_PRO_PATH . 'includes/campaigns/views/mix-match/floating.php';
				$file_path = apply_filters( 'revenue_campaign_view_path', $file_path, 'mix_match', 'floating', $campaign );

				ob_start();
				if ( file_exists( $file_path ) ) {
					extract( $data ); //phpcs:ignore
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
