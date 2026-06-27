/**
 * Advance Order Table — Admin UI
 */
(function ($) {
	'use strict';

	var cfg = window.aotAdmin || {};

	$(document).ready(function () {

		// -----------------------------------------------------------------------
		// View order detail modal
		// -----------------------------------------------------------------------

		$(document).on('click', '.aot-view-detail', function () {
			var orderId = $(this).data('order-id');
			var $modal  = $('#aot-order-modal');
			var $body   = $('#aot-modal-body');

			$body.html('<div class="aot-loading"><span class="spinner is-active"></span> Loading...</div>');
			$modal.fadeIn(200);

			$.ajax({
				url: cfg.ajaxUrl,
				type: 'POST',
				data: {
					action:   'aot_get_order_detail',
					nonce:    cfg.nonce,
					order_id: orderId
				},
				success: function (response) {
					if (response.success) {
						$body.html(response.data.html);
					} else {
						$body.html('<p class="aot-error">' + (response.data.message || 'Error loading order.') + '</p>');
					}
				},
				error: function () {
					$body.html('<p class="aot-error">Connection error. Please try again.</p>');
				}
			});
		});

		$(document).on('click', '#aot-order-modal .aot-modal-overlay, #aot-order-modal .aot-modal-close', function () {
			$('#aot-order-modal').fadeOut(200);
		});

		$(document).on('keydown', function (e) {
			if (e.key === 'Escape' && $('#aot-order-modal').is(':visible')) {
				$('#aot-order-modal').fadeOut(200);
			}
		});

		// -----------------------------------------------------------------------
		// Toggle password visibility on settings page
		// -----------------------------------------------------------------------

		$(document).on('click', '.aot-toggle-password', function () {
			var targetId = $(this).data('target');
			var $input   = $('#' + targetId);
			var $icon    = $(this).find('.dashicons');

			if ($input.attr('type') === 'password') {
				$input.attr('type', 'text');
				$icon.removeClass('dashicons-visibility').addClass('dashicons-hidden');
			} else {
				$input.attr('type', 'password');
				$icon.removeClass('dashicons-hidden').addClass('dashicons-visibility');
			}
		});

		// -----------------------------------------------------------------------
		// Confirm password match on settings form
		// -----------------------------------------------------------------------

		$('.aot-settings-form').on('submit', function (e) {
			var newPass     = $('#aot_new_password').val();
			var confirmPass = $('#aot_confirm_password').val();

			if (newPass && newPass !== confirmPass) {
				e.preventDefault();
				alert('Passwords do not match. Please re-enter.');
				$('#aot_confirm_password').val('').focus();
			}
		});

		// -----------------------------------------------------------------------
		// Auto-dismiss notices
		// -----------------------------------------------------------------------

		setTimeout(function () {
			$('.notice.is-dismissible').fadeOut(400);
		}, 5000);

	});

})(jQuery);
