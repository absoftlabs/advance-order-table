/**
 * Advance Order Table — Delete Protection
 * Intercepts order deletion on WooCommerce order pages and shows a password modal.
 */
(function ($) {
	'use strict';

	var cfg             = window.aotProtection || {};
	var pendingAction   = null;   // { type, element|formEl, href }
	var bypassIntercept = false;  // flag: skip next interception (re-trigger after auth)

	// -------------------------------------------------------------------------
	// Modal HTML (initially hidden)
	// -------------------------------------------------------------------------

	var modalHTML = [
		'<div id="aot-protection-modal" class="aot-modal" style="display:none;">',
		'  <div class="aot-modal-overlay"></div>',
		'  <div class="aot-modal-content aot-modal-small">',
		'    <div class="aot-modal-header">',
		'      <h2><span class="dashicons dashicons-lock"></span> ' + cfg.i18n.modalTitle + '</h2>',
		'    </div>',
		'    <div class="aot-modal-body">',
		'      <p class="aot-modal-desc">' + cfg.i18n.modalDesc + '</p>',
		'      <div class="aot-password-field">',
		'        <input type="password" id="aot-delete-password" class="regular-text"',
		'               placeholder="' + cfg.i18n.placeholder + '" autocomplete="off">',
		'        <button type="button" class="button aot-toggle-password" data-target="aot-delete-password">',
		'          <span class="dashicons dashicons-visibility"></span>',
		'        </button>',
		'      </div>',
		'      <div id="aot-password-error" class="aot-error-msg" style="display:none;"></div>',
		'    </div>',
		'    <div class="aot-modal-footer">',
		'      <button id="aot-confirm-delete" class="button button-primary button-large aot-btn-danger">',
		'        <span class="dashicons dashicons-trash"></span>',
		'        <span id="aot-confirm-label">' + cfg.i18n.btnConfirm + '</span>',
		'      </button>',
		'      <button id="aot-cancel-delete" class="button button-large">' + cfg.i18n.btnCancel + '</button>',
		'    </div>',
		'  </div>',
		'</div>'
	].join('');

	// -------------------------------------------------------------------------
	// Init
	// -------------------------------------------------------------------------

	function init() {
		$('body').append(modalHTML);
		bindModalEvents();

		if (cfg.isOrderList) {
			interceptOrderList();
		}
		if (cfg.isOrderDetail) {
			interceptOrderDetail();
		}
	}

	// -------------------------------------------------------------------------
	// Selectors for delete/trash actions
	// -------------------------------------------------------------------------

	// All selectors that could trigger a delete or trash on the order list
	var LINK_SELECTORS = [
		'.row-actions a[href*="action=trash"]',
		'.row-actions a[href*="action=delete"]',
		'a.submitdelete',
		'.wc-action-button-trash',
		'.wc-action-button-delete',
		'td.order_actions a[href*="action=trash"]',
		'a[href*="action=trash"][href*="page=wc-orders"]',
	].join(', ');

	var DETAIL_LINK_SELECTORS = [
		'a.submitdelete',
		'#delete-action a',
		'a[href*="action=trash"]',
		'a[href*="action=delete"]',
	].join(', ');

	// -------------------------------------------------------------------------
	// Intercept order list page
	// -------------------------------------------------------------------------

	function interceptOrderList() {

		// Row action links
		$(document).on('click', LINK_SELECTORS, function (e) {
			if (bypassIntercept) {
				bypassIntercept = false;
				return; // let it through
			}

			e.preventDefault();
			e.stopImmediatePropagation();

			pendingAction = {
				type:    'link',
				element: this,
				href:    $(this).prop('href'), // .prop() gives absolute URL
			};
			showModal();
		});

		// Bulk action form (legacy: #posts-filter, HPOS: different form)
		$(document).on('submit', 'form#posts-filter, form#wc-orders-filter, form[name="posts-filter"]', function (e) {
			if (bypassIntercept) {
				bypassIntercept = false;
				return; // let it through
			}

			// Determine selected bulk action
			var $form   = $(this);
			var action1 = $form.find('select[name="action"]').val();
			var action2 = $form.find('select[name="action2"]').val();
			var action  = (action1 && action1 !== '-1') ? action1 : action2;

			if (action !== 'trash' && action !== 'delete') {
				return; // Not a delete/trash bulk action
			}

			// Check that at least one order is selected
			var $checked = $form.find('input[name="post[]"]:checked, input[name="id[]"]:checked, input[name="order_ids[]"]:checked');
			if ($checked.length === 0) {
				return;
			}

			e.preventDefault();
			pendingAction = {
				type:   'form',
				formEl: this, // Native DOM element (not jQuery)
			};
			showModal();
		});
	}

	// -------------------------------------------------------------------------
	// Intercept order detail page
	// -------------------------------------------------------------------------

	function interceptOrderDetail() {
		$(document).on('click', DETAIL_LINK_SELECTORS, function (e) {
			if (bypassIntercept) {
				bypassIntercept = false;
				return;
			}
			e.preventDefault();
			e.stopImmediatePropagation();

			pendingAction = {
				type:    'link',
				element: this,
				href:    $(this).prop('href'),
			};
			showModal();
		});
	}

	// -------------------------------------------------------------------------
	// Modal control
	// -------------------------------------------------------------------------

	function showModal() {
		$('#aot-protection-modal').fadeIn(200);
		setTimeout(function () { $('#aot-delete-password').focus(); }, 220);
		$('#aot-delete-password').val('');
		$('#aot-password-error').hide().text('');
		resetConfirmButton();
	}

	function hideModal() {
		$('#aot-protection-modal').fadeOut(200);
		pendingAction = null;
	}

	function resetConfirmButton() {
		$('#aot-confirm-delete').prop('disabled', false);
		$('#aot-confirm-label').text(cfg.i18n.btnConfirm);
	}

	function setConfirmLoading() {
		$('#aot-confirm-delete').prop('disabled', true);
		$('#aot-confirm-label').text(cfg.i18n.verifying);
	}

	function bindModalEvents() {

		$(document).on('click', '#aot-cancel-delete, #aot-protection-modal .aot-modal-overlay', function () {
			hideModal();
		});

		$(document).on('click', '#aot-confirm-delete', function () {
			verifyAndProceed();
		});

		$(document).on('keydown', '#aot-delete-password', function (e) {
			if (e.key === 'Enter') {
				verifyAndProceed();
			}
			$('#aot-password-error').slideUp(100);
		});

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

		$(document).on('keydown', function (e) {
			if (e.key === 'Escape' && $('#aot-protection-modal').is(':visible')) {
				hideModal();
			}
		});
	}

	// -------------------------------------------------------------------------
	// Verify password via AJAX then proceed with the action
	// -------------------------------------------------------------------------

	function verifyAndProceed() {
		var password = $('#aot-delete-password').val();
		if (!password) {
			showError(cfg.i18n.placeholder);
			return;
		}

		setConfirmLoading();

		$.ajax({
			url:  cfg.ajaxUrl,
			type: 'POST',
			data: {
				action:   'aot_verify_password',
				nonce:    cfg.nonce,
				password: password,
			},
			success: function (response) {
				if (response.success) {
					// Password verified — hide modal and execute the pending action
					$('#aot-protection-modal').hide(); // instant hide before navigation
					proceedWithAction();
				} else {
					resetConfirmButton();
					var msg = (response.data && response.data.no_password)
						? cfg.i18n.noPassword
						: cfg.i18n.wrongPassword;
					showError(msg);
					$('#aot-delete-password').val('').focus();
				}
			},
			error: function () {
				resetConfirmButton();
				showError(cfg.i18n.wrongPassword);
			},
		});
	}

	// -------------------------------------------------------------------------
	// Execute the captured action after auth
	// -------------------------------------------------------------------------

	function proceedWithAction() {
		if (!pendingAction) {
			return;
		}

		if (pendingAction.type === 'link') {
			var href = pendingAction.href;

			// If we have a real URL, navigate directly (most reliable)
			if (href && href !== '#' && !/^javascript:/i.test(href) && href !== window.location.href) {
				window.location.href = href;
				return;
			}

			// Fallback: re-trigger the native click with bypass flag set
			bypassIntercept = true;
			pendingAction.element.click();

		} else if (pendingAction.type === 'form') {
			// Use native HTMLFormElement.submit() — this bypasses ALL jQuery event
			// handlers (including our own interceptor) and submits directly.
			pendingAction.formEl.submit();
		}
	}

	function showError(msg) {
		$('#aot-password-error').text(msg).slideDown(150);
	}

	// -------------------------------------------------------------------------
	// Kick off
	// -------------------------------------------------------------------------

	$(document).ready(init);

})(jQuery);
