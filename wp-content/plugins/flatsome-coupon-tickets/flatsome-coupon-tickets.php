<?php
/**
 * Plugin Name: Flatsome Coupon Tickets
 * Description: Hiển thị coupon WooCommerce dạng vé, sao chép mã, popup thông tin và tự khóa coupon hết hạn.
 * Version: 1.0.5
 * Author: Custom for Flatsome
 * Requires Plugins: woocommerce
 * Text Domain: flatsome-coupon-tickets
 */

defined( 'ABSPATH' ) || exit;

final class LTN_Flatsome_Coupon_Tickets {

	const VERSION  = '1.0.5';
	const META_KEY = '_ltn_coupon_display_condition';

	private static $assets_printed = false;
	private static $instance       = 0;

	public static function init() {
		add_action( 'woocommerce_coupon_options', array( __CLASS__, 'add_condition_field' ), 10, 2 );
		add_action( 'woocommerce_coupon_options_save', array( __CLASS__, 'save_condition_field' ), 10, 2 );
		add_shortcode( 'coupon_cards', array( __CLASS__, 'render_shortcode' ) );
	}

	/**
	 * Thêm ô nhập điều kiện vào trang sửa coupon WooCommerce.
	 */
	public static function add_condition_field( $coupon_id = 0, $coupon = null ) {
		if ( ! function_exists( 'woocommerce_wp_textarea_input' ) ) {
			return;
		}

		if ( ! $coupon_id ) {
			global $post;
			$coupon_id = $post instanceof WP_Post ? $post->ID : 0;
		}

		echo '<div class="options_group">';

		woocommerce_wp_textarea_input(
			array(
				'id'                => self::META_KEY,
				'label'             => 'Điều kiện hiển thị',
				'value'             => get_post_meta( $coupon_id, self::META_KEY, true ),
				'placeholder'       => 'Ví dụ: Áp dụng cho đơn hàng từ 1.500.000đ. Không áp dụng cùng chương trình khác.',
				'description'       => 'Nội dung này xuất hiện khi khách nhấn biểu tượng chữ i trên coupon.',
				'desc_tip'          => true,
				'custom_attributes' => array(
					'rows' => '4',
				),
			)
		);

		echo '</div>';
	}

	/**
	 * Lưu điều kiện hiển thị của coupon.
	 */
	public static function save_condition_field( $post_id, $coupon = null ) {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		if ( isset( $_POST[ self::META_KEY ] ) ) {
			$value = sanitize_textarea_field( wp_unslash( $_POST[ self::META_KEY ] ) );
			update_post_meta( $post_id, self::META_KEY, $value );
		}
	}

	/**
	 * Shortcode: [coupon_cards codes="GIAM200,GIAM100"]
	 */
	public static function render_shortcode( $atts ) {
		if ( ! class_exists( 'WC_Coupon' ) ) {
			return current_user_can( 'manage_options' )
				? '<p>Flatsome Coupon Tickets cần WooCommerce hoạt động.</p>'
				: '';
		}

		$atts = shortcode_atts(
			array(
				'codes'    => '',
				'title'    => 'Mã giảm giá dành cho bạn',
				'subtitle' => 'Ưu đãi độc quyền',
				'primary'  => '#083d32',
				'icon'     => '#ed3f45',
				'cutout'   => '#ffffff',
			),
			$atts,
			'coupon_cards'
		);

		$codes = array_filter(
			array_map(
				'trim',
				explode( ',', sanitize_text_field( $atts['codes'] ) )
			)
		);

		if ( empty( $codes ) ) {
			return current_user_can( 'manage_woocommerce' )
				? '<p>Hãy thêm mã vào shortcode, ví dụ: <code>[coupon_cards codes="GIAM200,GIAM100"]</code></p>'
				: '';
		}

		$primary = sanitize_hex_color( $atts['primary'] );
		$icon    = sanitize_hex_color( $atts['icon'] );
		$cutout  = sanitize_hex_color( $atts['cutout'] );

		$primary = $primary ? $primary : '#083d32';
		$icon    = $icon ? $icon : '#ed3f45';
		$cutout  = $cutout ? $cutout : '#ffffff';

		self::$instance++;
		$instance_id = 'ltn-coupon-section-' . self::$instance;

		$cards = '';

		foreach ( $codes as $requested_code ) {
			$coupon = new WC_Coupon( sanitize_text_field( $requested_code ) );

			if ( ! $coupon->get_id() || 'publish' !== get_post_status( $coupon->get_id() ) ) {
				continue;
			}

			$cards .= self::render_coupon_card( $coupon );
		}

		if ( '' === $cards ) {
			return current_user_can( 'manage_woocommerce' )
				? '<p>Không tìm thấy coupon hợp lệ trong shortcode.</p>'
				: '';
		}

		$style = sprintf(
			'--ltn-primary:%1$s;--ltn-icon:%2$s;--ltn-cutout:%3$s;',
			$primary,
			$icon,
			$cutout
		);

		$output  = '<section id="' . esc_attr( $instance_id ) . '" class="ltn-coupon-section" style="' . esc_attr( $style ) . '">';
		$output .= '<header class="ltn-coupon-heading">';

		if ( '' !== trim( $atts['subtitle'] ) ) {
			$output .= '<div class="ltn-coupon-subtitle">' . esc_html( $atts['subtitle'] ) . '</div>';
		}

		if ( '' !== trim( $atts['title'] ) ) {
			$output .= '<h2>' . esc_html( $atts['title'] ) . '</h2>';
		}

		$output .= '<div class="ltn-heading-mark" aria-hidden="true"><span></span><i></i><span></span></div>';
		$output .= '<div class="ltn-coupon-message" aria-live="polite"></div>';
		$output .= '</header>';
		$output .= '<div class="ltn-coupon-grid">' . $cards . '</div>';
		$output .= self::render_modal( $instance_id );
		$output .= '</section>';

		if ( ! self::$assets_printed ) {
			self::$assets_printed = true;
			$output              .= self::assets();
		}

		return $output;
	}

	private static function render_coupon_card( WC_Coupon $coupon ) {
		$code        = $coupon->get_code();
		$description = trim( wp_strip_all_tags( $coupon->get_description() ) );
		$date        = $coupon->get_date_expires();
		$expiry      = $date ? $date->getTimestamp() : 0;
		$is_expired  = $expiry > 0 && time() >= $expiry;

		$usage_limit = (int) $coupon->get_usage_limit();
		$usage_count = (int) $coupon->get_usage_count();
		$is_used_up  = $usage_limit > 0 && $usage_count >= $usage_limit;
		$is_disabled = $is_expired || $is_used_up;

		if ( '' === $description ) {
			$description = self::discount_summary( $coupon );
		}

		$condition = trim( (string) get_post_meta( $coupon->get_id(), self::META_KEY, true ) );

		if ( '' === $condition ) {
			$condition = self::automatic_condition( $coupon );
		}

		$expiry_text = $expiry
			? wp_date( 'd/m/Y', $expiry, wp_timezone() )
			: 'Không giới hạn';

		$status_text = $is_expired || $is_used_up ? 'Đã hết hạn' : 'Copy mã';
		$classes     = 'ltn-coupon-ticket';

		if ( $is_disabled ) {
			$classes .= ' is-expired';
		}

		$output  = '<article class="' . esc_attr( $classes ) . '"';
		$output .= ' data-code="' . esc_attr( $code ) . '"';
		$output .= ' data-expiry="' . esc_attr( (string) $expiry ) . '"';
		$output .= ' data-expiry-text="' . esc_attr( $expiry_text ) . '"';
		$output .= ' data-condition="' . esc_attr( $condition ) . '">';
		$output .= '<span class="ltn-ticket-notch ltn-ticket-notch-top" aria-hidden="true"></span>';
		$output .= '<span class="ltn-ticket-notch ltn-ticket-notch-bottom" aria-hidden="true"></span>';
		$output .= '<span class="ltn-ticket-separator" aria-hidden="true"></span>';
		$output .= '<div class="ltn-ticket-icon" aria-hidden="true">' . self::ticket_icon() . '</div>';
		$output .= '<div class="ltn-ticket-body">';
		$output .= '<button type="button" class="ltn-ticket-info" aria-label="Xem thông tin mã ' . esc_attr( $code ) . '">i</button>';
		$output .= '<strong class="ltn-ticket-code">' . esc_html( strtoupper( $code ) ) . '</strong>';
		$output .= '<div class="ltn-ticket-description">' . esc_html( $description ) . '</div>';
		$output .= '<div class="ltn-ticket-bottom">';
		$output .= '<span class="ltn-ticket-expiry">HSD: ' . esc_html( $expiry_text ) . '</span>';
		$output .= '<button type="button" class="ltn-ticket-copy" data-code="' . esc_attr( $code ) . '"';

		if ( $is_disabled ) {
			$output .= ' disabled aria-disabled="true"';
		}

		$output .= '>' . esc_html( $status_text ) . '</button>';
		$output .= '</div></div>';
		$output .= '<span class="ltn-ticket-slash" aria-hidden="true"></span>';
		$output .= '</article>';

		return $output;
	}

	private static function render_modal( $instance_id ) {
		$title_id = $instance_id . '-modal-title';

		return '<div class="ltn-coupon-modal" hidden>'
			. '<div class="ltn-coupon-modal-box" role="dialog" aria-modal="true" aria-labelledby="' . esc_attr( $title_id ) . '">'
			. '<header class="ltn-modal-header"><h3 id="' . esc_attr( $title_id ) . '">Thông tin mã giảm giá</h3>'
			. '<button type="button" class="ltn-modal-close" aria-label="Đóng">×</button></header>'
			. '<div class="ltn-modal-content">'
			. '<div class="ltn-modal-row"><strong>Mã giảm giá:</strong><span data-modal-code></span></div>'
			. '<div class="ltn-modal-row"><strong>Ngày hết hạn:</strong><span data-modal-expiry></span></div>'
			. '<div class="ltn-modal-row"><strong>Điều kiện:</strong><span data-modal-condition></span></div>'
			. '</div></div></div>';
	}

	private static function discount_summary( WC_Coupon $coupon ) {
		$amount = $coupon->get_amount();
		$type   = $coupon->get_discount_type();

		switch ( $type ) {
			case 'percent':
				$text = 'Giảm ' . wc_format_localized_decimal( $amount ) . '%';
				break;

			case 'fixed_product':
				$text = 'Giảm ' . wp_strip_all_tags( wc_price( $amount ) ) . ' mỗi sản phẩm';
				break;

			case 'fixed_cart':
			default:
				$text = 'Giảm ' . wp_strip_all_tags( wc_price( $amount ) );
				break;
		}

		if ( $coupon->get_free_shipping() ) {
			$text = (float) $amount > 0
				? $text . ' và miễn phí vận chuyển'
				: 'Miễn phí vận chuyển';
		}

		return $text;
	}

	private static function automatic_condition( WC_Coupon $coupon ) {
		$conditions = array();
		$minimum    = (float) $coupon->get_minimum_amount();
		$maximum    = (float) $coupon->get_maximum_amount();

		if ( $minimum > 0 ) {
			$conditions[] = 'Áp dụng cho đơn hàng từ ' . wp_strip_all_tags( wc_price( $minimum ) ) . '.';
		}

		if ( $maximum > 0 ) {
			$conditions[] = 'Giá trị đơn hàng tối đa ' . wp_strip_all_tags( wc_price( $maximum ) ) . '.';
		}

		if ( $coupon->get_individual_use() ) {
			$conditions[] = 'Không áp dụng đồng thời với mã giảm giá khác.';
		}

		if ( $coupon->get_exclude_sale_items() ) {
			$conditions[] = 'Không áp dụng cho sản phẩm đang giảm giá.';
		}

		if ( empty( $conditions ) ) {
			$conditions[] = 'Áp dụng theo điều kiện của chương trình ưu đãi.';
		}

		return implode( ' ', $conditions );
	}

	private static function ticket_icon() {
		return '<svg viewBox="0 0 72 72" fill="none" xmlns="http://www.w3.org/2000/svg">'
			. '<path d="M12 28h48v10c-5 0-8 4-8 8s3 8 8 8v10H12V54c5 0 8-4 8-8s-3-8-8-8V28Z" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/>'
			. '<path d="M36 28v36" stroke="currentColor" stroke-width="3" stroke-dasharray="3 4"/>'
			. '<path d="M27 28c-8-3-11-9-8-13 4-5 13 2 17 13M45 28c8-3 11-9 8-13-4-5-13 2-17 13" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>'
			. '<circle cx="29" cy="43" r="3" stroke="currentColor" stroke-width="3"/>'
			. '<circle cx="43" cy="55" r="3" stroke="currentColor" stroke-width="3"/>'
			. '<path d="m29 57 14-16" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>'
			. '</svg>';
	}

	private static function assets() {
		return <<<'LTN_ASSETS'
<style>
.ltn-coupon-section{--ltn-primary:#083d32;--ltn-icon:#ed3f45;--ltn-cutout:#fff;width:100%;margin:30px 0}.ltn-coupon-heading{text-align:center;margin-bottom:26px}.ltn-coupon-subtitle{color:var(--ltn-primary);font-size:15px;letter-spacing:.4px;text-transform:uppercase}.ltn-coupon-heading h2{margin:6px 0 12px;color:#303030;font-size:30px;line-height:1.25}.ltn-heading-mark{display:flex;align-items:center;justify-content:center;gap:10px;color:var(--ltn-primary)}.ltn-heading-mark span{width:42px;height:1px;background:currentColor}.ltn-heading-mark i{display:block;width:10px;height:10px;border:1px solid currentColor;transform:rotate(45deg)}.ltn-coupon-message{min-height:20px;margin-top:7px;color:var(--ltn-primary);font-size:13px;font-weight:600}.ltn-coupon-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(360px,1fr));gap:22px}.ltn-coupon-ticket{position:relative;display:grid;grid-template-columns:34% 66%;min-height:146px;overflow:hidden;color:#353535;background:#fff;border:1px solid #e2e2e2;border-radius:7px;box-shadow:0 4px 14px rgba(0,0,0,.12);cursor:pointer;transition:transform .2s ease,box-shadow .2s ease}.ltn-coupon-ticket:not(.is-expired):hover{transform:translateY(-3px);box-shadow:0 8px 22px rgba(0,0,0,.17)}.ltn-ticket-icon{display:flex;align-items:center;justify-content:center;padding:15px;color:var(--ltn-icon)}.ltn-ticket-icon svg{display:block;width:76px;max-width:100%;height:auto}.ltn-ticket-body{position:relative;display:flex;flex-direction:column;gap:6px;min-width:0;padding:18px 12px 11px 15px}.ltn-ticket-code{display:block;padding-right:34px;overflow:hidden;font-size:19px;line-height:1.3;text-overflow:ellipsis;white-space:nowrap}.ltn-ticket-description{font-size:14px;line-height:1.45}.ltn-ticket-info{position:absolute;z-index:6;top:8px;right:8px;display:flex;align-items:center;justify-content:center;width:25px;height:25px;margin:0;padding:0;color:var(--ltn-primary);font:600 14px/1 Arial,sans-serif;background:#fff;border:1px solid currentColor;border-radius:50%;cursor:pointer}.ltn-ticket-bottom{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-top:auto}.ltn-ticket-expiry{font-size:12px;line-height:1.3;white-space:nowrap}.ltn-ticket-copy{position:relative;z-index:6;flex:0 0 auto;min-height:31px;margin:0;padding:5px 13px;color:#fff;font-family:inherit;font-size:13px;font-weight:500;line-height:1.2;background:var(--ltn-primary);border:1px solid var(--ltn-primary);border-radius:0;cursor:pointer;text-transform:none}.ltn-ticket-separator{position:absolute;z-index:2;top:13px;bottom:13px;left:34%;border-left:1px dashed #cacaca;pointer-events:none}.ltn-ticket-notch{position:absolute;z-index:4;left:34%;width:20px;height:20px;background:var(--ltn-cutout);border-radius:50%;pointer-events:none}.ltn-ticket-notch-top{top:0;transform:translate(-50%,-50%)}.ltn-ticket-notch-bottom{bottom:0;transform:translate(-50%,50%)}.ltn-ticket-slash{display:none;position:absolute;z-index:4;top:50%;left:-10%;width:120%;height:5px;background:rgba(70,70,70,.72);transform:rotate(-10deg);pointer-events:none}.ltn-coupon-ticket.is-expired{color:#777;background:#d7d7d7;box-shadow:none;cursor:default;filter:grayscale(1);opacity:.72}.ltn-coupon-ticket.is-expired .ltn-ticket-slash{display:block}.ltn-coupon-ticket.is-expired .ltn-ticket-copy{color:#777;background:#eee;border-color:#aaa;cursor:not-allowed}.ltn-coupon-ticket.is-expired .ltn-ticket-info{filter:none;opacity:1}.ltn-coupon-modal[hidden]{display:none!important}.ltn-coupon-modal{position:fixed;z-index:999999;inset:0;display:flex;align-items:center;justify-content:center;padding:20px;background:rgba(0,0,0,.55)}.ltn-coupon-modal-box{width:min(590px,100%);overflow:hidden;background:#fff;border-radius:7px;box-shadow:0 18px 55px rgba(0,0,0,.28)}.ltn-modal-header{display:flex;align-items:center;justify-content:space-between;gap:15px;padding:16px 18px;color:#fff;background:var(--ltn-primary)}.ltn-modal-header h3{margin:0;color:inherit;font-size:23px;font-weight:500}.ltn-modal-close{display:flex;align-items:center;justify-content:center;width:34px;height:34px;margin:0;padding:0;color:#fff;font:300 34px/1 Arial,sans-serif;background:transparent;border:0;cursor:pointer}.ltn-modal-content{color:#3e3e3e;background:#fff}.ltn-modal-row{display:grid;grid-template-columns:150px minmax(0,1fr);gap:18px;padding:18px;border-bottom:1px solid #eee;font-size:17px;line-height:1.55}.ltn-modal-row:last-child{border-bottom:0}.ltn-modal-row strong{color:var(--ltn-primary);font-weight:500}.ltn-modal-row [data-modal-condition]{white-space:pre-line}.ltn-modal-open{overflow:hidden}@media(max-width:600px){.ltn-coupon-grid{grid-template-columns:1fr}.ltn-coupon-heading h2{font-size:25px}.ltn-modal-row{grid-template-columns:1fr;gap:5px;padding:14px 16px;font-size:15px}}@media(max-width:360px){.ltn-coupon-ticket{grid-template-columns:31% 69%}.ltn-ticket-separator,.ltn-ticket-notch{left:31%}.ltn-ticket-icon{padding:9px}.ltn-ticket-body{padding-left:11px}.ltn-ticket-bottom{align-items:flex-start;flex-direction:column}.ltn-ticket-expiry{white-space:normal}}@media(prefers-reduced-motion:reduce){.ltn-coupon-ticket{transition:none}.ltn-coupon-ticket:not(.is-expired):hover{transform:none}}
/* Bố cục v1.0.3: tối đa 4 vé trên desktop, tự giảm cột khi màn hình hẹp. */
@media(min-width:1200px){.ltn-coupon-grid{grid-template-columns:repeat(4,minmax(0,1fr));gap:16px}}
@media(min-width:820px) and (max-width:1199px){.ltn-coupon-grid{grid-template-columns:repeat(3,minmax(0,1fr));gap:18px}}
@media(min-width:601px) and (max-width:819px){.ltn-coupon-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}}
@media(min-width:601px){.ltn-coupon-ticket{grid-template-columns:28% 72%}.ltn-ticket-separator,.ltn-ticket-notch{left:28%}.ltn-ticket-icon{padding:10px}.ltn-ticket-icon svg{width:60px}.ltn-ticket-body{padding:16px 10px 10px 12px}.ltn-ticket-code{padding-right:30px;overflow-wrap:anywhere;font-size:17px;text-overflow:clip;white-space:normal}.ltn-ticket-expiry{font-size:11px}.ltn-ticket-copy{padding:5px 9px;font-size:12px}}
@media(max-width:600px){.ltn-coupon-grid{grid-template-columns:1fr}}
/* Khóa kích thước vé trước các quy tắc article/grid của Flatsome. */
section.ltn-coupon-section .ltn-coupon-grid{width:100%!important;justify-items:stretch!important;align-items:stretch!important}
section.ltn-coupon-section .ltn-coupon-grid>.ltn-coupon-ticket{display:grid!important;width:100%!important;min-width:0!important;max-width:none!important;margin:0!important;justify-self:stretch!important;align-self:stretch!important;box-sizing:border-box!important}
/* Đồng bộ vị trí nội dung và nút thao tác giữa các vé. */
@media(min-width:601px){section.ltn-coupon-section .ltn-ticket-code{min-height:44px}section.ltn-coupon-section .ltn-ticket-bottom{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:end;gap:6px;width:100%}section.ltn-coupon-section .ltn-ticket-expiry{display:block;min-width:0;white-space:normal;overflow-wrap:normal;word-break:normal}section.ltn-coupon-section .ltn-ticket-copy{min-width:70px;margin:0!important;justify-self:end}}
</style>
<script>
(function(){'use strict';function fallbackCopy(text,root){var field=document.createElement('textarea');field.value=text;field.setAttribute('readonly','');field.style.position='fixed';field.style.opacity='0';root.appendChild(field);field.select();document.execCommand('copy');root.removeChild(field)}function copyCode(code,button,section){var message=section.querySelector('.ltn-coupon-message');var done=function(){if(message){message.textContent='Đã sao chép mã '+code}if(button){button.textContent='Đã copy'}window.setTimeout(function(){if(message){message.textContent=''}if(button&&!button.disabled){button.textContent='Copy mã'}},1800)};if(navigator.clipboard&&window.isSecureContext){navigator.clipboard.writeText(code).then(done).catch(function(){fallbackCopy(code,section);done()})}else{fallbackCopy(code,section);done()}}function initSection(section){if(section.dataset.ltnReady==='1'){return}section.dataset.ltnReady='1';var modal=section.querySelector('.ltn-coupon-modal');var closeButton=section.querySelector('.ltn-modal-close');if(modal){var primaryColor=window.getComputedStyle(section).getPropertyValue('--ltn-primary').trim();if(primaryColor){modal.style.setProperty('--ltn-primary',primaryColor)}document.body.appendChild(modal)}var lastTrigger=null;var closeModal=function(){if(!modal){return}modal.hidden=true;document.documentElement.classList.remove('ltn-modal-open');if(lastTrigger){lastTrigger.focus()}};section.querySelectorAll('.ltn-coupon-ticket').forEach(function(ticket){var expiry=parseInt(ticket.dataset.expiry||'0',10);var copyButton=ticket.querySelector('.ltn-ticket-copy');if(expiry>0&&Math.floor(Date.now()/1000)>=expiry){ticket.classList.add('is-expired');if(copyButton){copyButton.disabled=true;copyButton.setAttribute('aria-disabled','true');copyButton.textContent='Đã hết hạn'}}ticket.addEventListener('click',function(event){if(event.target.closest('.ltn-ticket-info')||event.target.closest('.ltn-ticket-copy')||ticket.classList.contains('is-expired')){return}if(copyButton&&!copyButton.disabled){copyCode(ticket.dataset.code,copyButton,section)}})});section.querySelectorAll('.ltn-ticket-info').forEach(function(trigger){trigger.addEventListener('click',function(event){event.stopPropagation();var ticket=trigger.closest('.ltn-coupon-ticket');if(!ticket||!modal){return}lastTrigger=trigger;modal.querySelector('[data-modal-code]').textContent=ticket.dataset.code||'';modal.querySelector('[data-modal-expiry]').textContent=ticket.dataset.expiryText||'';modal.querySelector('[data-modal-condition]').textContent=ticket.dataset.condition||'';modal.hidden=false;document.documentElement.classList.add('ltn-modal-open');if(closeButton){closeButton.focus()}})});section.querySelectorAll('.ltn-ticket-copy[data-code]').forEach(function(button){button.addEventListener('click',function(event){event.stopPropagation();if(!button.disabled){copyCode(button.dataset.code,button,section)}})});if(closeButton){closeButton.addEventListener('click',closeModal)}if(modal){modal.addEventListener('click',function(event){if(event.target===modal){closeModal()}})}document.addEventListener('keydown',function(event){if(event.key==='Escape'&&modal&&!modal.hidden){closeModal()}})}function init(){document.querySelectorAll('.ltn-coupon-section').forEach(initSection)}if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',init)}else{init()}})();
</script>
LTN_ASSETS;
	}
}

LTN_Flatsome_Coupon_Tickets::init();
