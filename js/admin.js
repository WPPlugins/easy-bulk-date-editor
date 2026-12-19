/* Easy Bulk Date Editor – admin script */
(function ($) {
	'use strict';

	var i18n = EasyBDEData.i18n;

	var state = {
		filter_by: 'category',
		filter_val: 0,
		paged: 1,
		max_num_pages: 1
	};

	/**
	 * Minimal sprintf for positional placeholders (%1$s, %2$s, ...).
	 */
	function sprintf(str) {
		var args = Array.prototype.slice.call(arguments, 1);
		return str.replace(/%(\d+)\$s/g, function (match, index) {
			return typeof args[index - 1] !== 'undefined' ? args[index - 1] : match;
		});
	}

	function escapeHtml(text) {
		return String(text === null || typeof text === 'undefined' ? '' : text).replace(/[&"'<>]/g, function (a) {
			return { '&': '&amp;', '"': '&quot;', "'": '&#039;', '<': '&lt;', '>': '&gt;' }[a];
		});
	}

	function pad(n) {
		return (n < 10 ? '0' : '') + n;
	}

	/**
	 * Shift a "YYYY-MM-DDTHH:MM" value by a number of minutes.
	 *
	 * The arithmetic is done in UTC on purpose: the value is a wall-clock time in the site
	 * timezone, so the browser's own timezone (and its DST changes) must not interfere.
	 *
	 * @param {string} value        Value of a datetime-local input.
	 * @param {number} totalMinutes Minutes to add (can be negative).
	 * @return {string|null} The shifted value, or null if the input could not be parsed.
	 */
	function shiftDatetime(value, totalMinutes) {
		var match = /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})/.exec(value || '');
		if (!match) {
			return null;
		}
		var ms = Date.UTC(
			parseInt(match[1], 10),
			parseInt(match[2], 10) - 1,
			parseInt(match[3], 10),
			parseInt(match[4], 10),
			parseInt(match[5], 10)
		) + totalMinutes * 60000;
		var dt = new Date(ms);
		return dt.getUTCFullYear() + '-' + pad(dt.getUTCMonth() + 1) + '-' + pad(dt.getUTCDate()) +
			'T' + pad(dt.getUTCHours()) + ':' + pad(dt.getUTCMinutes());
	}

	function renderPagination() {
		var paged = state.paged || 1;
		var max = state.max_num_pages || 1;
		if (max <= 1) {
			return '';
		}

		var html = [];
		html.push('<div class="easybde_pagination">');
		html.push('<button type="button" class="button easybde_page" data-page="' + Math.max(1, paged - 1) + '"' + (paged <= 1 ? ' disabled' : '') + '>' + escapeHtml(i18n.prev) + '</button>');

		// Compact page range around the current page (max 7 buttons).
		var start = Math.max(1, paged - 3);
		var end = Math.min(max, paged + 3);
		if (end - start < 6) {
			start = Math.max(1, end - 6);
			end = Math.min(max, start + 6);
		}

		if (start > 1) {
			html.push('<button type="button" class="button easybde_page" data-page="1">1</button>');
			if (start > 2) {
				html.push('<span class="easybde-ellipsis">…</span>');
			}
		}

		for (var p = start; p <= end; p++) {
			if (p === paged) {
				html.push('<span class="button button-primary" aria-current="page">' + p + '</span>');
			} else {
				html.push('<button type="button" class="button easybde_page" data-page="' + p + '">' + p + '</button>');
			}
		}

		if (end < max) {
			if (end < max - 1) {
				html.push('<span class="easybde-ellipsis">…</span>');
			}
			html.push('<button type="button" class="button easybde_page" data-page="' + max + '">' + max + '</button>');
		}

		html.push('<button type="button" class="button easybde_page" data-page="' + Math.min(max, paged + 1) + '"' + (paged >= max ? ' disabled' : '') + '>' + escapeHtml(i18n.next) + '</button>');
		html.push('<span class="easybde-page-info">' + escapeHtml(sprintf(i18n.page_of, paged, max)) + '</span>');
		html.push('</div>');
		return html.join('');
	}

	function renderTable(rows) {
		if (!rows || rows.length === 0) {
			$('#easybde_controls').hide();
			$('#easybde_table_wrap').html(renderPagination() + '<p>' + escapeHtml(i18n.no_posts) + '</p>' + renderPagination());
			return;
		}

		$('#easybde_controls').show();

		var html = [];
		html.push(renderPagination());
		html.push('<form id="easybde_form"><table class="wp-list-table widefat fixed striped"><thead><tr>');
		html.push('<th class="easybde-col-check"><input type="checkbox" id="easybde_select_all" aria-label="' + escapeHtml(i18n.select_all) + '" /></th>');
		html.push('<th class="easybde-col-id">' + escapeHtml(i18n.col_id) + '</th>');
		html.push('<th>' + escapeHtml(i18n.col_title) + '</th>');
		html.push('<th>' + escapeHtml(i18n.col_current) + '</th>');
		html.push('<th>' + escapeHtml(i18n.col_new_date) + '</th></tr></thead><tbody>');

		rows.forEach(function (r) {
			var id = parseInt(r.ID, 10);
			var disabled = r.can_edit ? '' : ' disabled';
			var title = escapeHtml(r.title);
			var titleCell = r.permalink
				? '<a href="' + escapeHtml(r.permalink) + '" target="_blank" rel="noopener noreferrer">' + title + '</a>'
				: title;

			html.push('<tr>');
			html.push('<td><input type="checkbox" class="easybde_select" data-id="' + id + '" aria-label="' + escapeHtml(i18n.select_row) + '"' + disabled + ' /></td>');
			html.push('<td>' + id + '</td>');
			html.push('<td>' + titleCell + '</td>');
			html.push('<td>' + escapeHtml(r.post_date_display) + '</td>');
			html.push('<td><input type="datetime-local" name="date_' + id + '" value="' + escapeHtml(r.post_date) + '" data-original="' + escapeHtml(r.post_date) + '" data-id="' + id + '" class="easybde_datetime" aria-label="' + escapeHtml(i18n.col_new_date) + '"' + disabled + ' /></td>');
			html.push('</tr>');
		});

		html.push('</tbody></table><p><button type="button" id="easybde_save" class="button button-primary">' + escapeHtml(i18n.save_changes) + '</button><span id="easybde_result"></span></p></form>');
		html.push(renderPagination());
		$('#easybde_table_wrap').html(html.join(''));
	}

	function getFilterValue() {
		if (state.filter_by === 'author') {
			return parseInt($('#easybde_author').val() || 0, 10);
		}
		return parseInt($('#easybde_category').val() || 0, 10);
	}

	/**
	 * Load one page of posts.
	 *
	 * @param {number} page   Page number.
	 * @param {string} notice Optional message to show in the status area once loaded.
	 */
	function loadPosts(page, notice) {
		state.paged = page || 1;
		state.filter_by = $('#easybde_filter_by').val() || 'category';
		state.filter_val = getFilterValue();

		$('#easybde_status').text(i18n.loading);

		$.post(EasyBDEData.ajax_url, {
			action: 'easybde_load_posts',
			filter_by: state.filter_by,
			filter_val: state.filter_val,
			paged: state.paged,
			nonce: EasyBDEData.nonce
		}).done(function (resp) {
			if (resp && resp.success) {
				var meta = (resp.data && resp.data.meta) ? resp.data.meta : {};
				state.paged = meta.paged || state.paged;
				state.max_num_pages = meta.max_num_pages || 1;

				var total = meta.found_posts || 0;
				$('#easybde_status').text(notice || sprintf(i18n.loaded, resp.data.count || 0, state.paged, state.max_num_pages, total));
				renderTable(resp.data.rows);
			} else {
				$('#easybde_status').text(i18n.error_loading);
			}
		}).fail(function () {
			$('#easybde_status').text(i18n.error_loading);
		});
	}

	// Tabs.
	$(document).on('click', '.easybde-tab-btn', function (e) {
		e.preventDefault();
		var $btn = $(this);
		$('.easybde-tab-btn').removeClass('active').attr('aria-selected', 'false');
		$btn.addClass('active').attr('aria-selected', 'true');
		$('.easybde-tab-content').removeClass('active');
		$('#' + $btn.data('tab')).addClass('active');
	});

	// Switch between category and author filters.
	$(document).on('change', '#easybde_filter_by', function () {
		if ($(this).val() === 'author') {
			$('#easybde_filter_category_wrap').hide();
			$('#easybde_filter_author_wrap').show();
		} else {
			$('#easybde_filter_author_wrap').hide();
			$('#easybde_filter_category_wrap').show();
		}
	});

	$(document).on('click', '#easybde_load', function (e) {
		e.preventDefault();
		loadPosts(1);
	});

	$(document).on('click', '.easybde_page', function (e) {
		e.preventDefault();
		var page = parseInt($(this).data('page') || 1, 10);
		loadPosts(page > 0 ? page : 1);
	});

	// Selection helpers (disabled rows are never selected).
	$(document).on('change', '#easybde_select_all', function () {
		$('.easybde_select:not(:disabled)').prop('checked', $(this).is(':checked'));
	});

	$(document).on('click', '#easybde_select_invert', function (e) {
		e.preventDefault();
		$('.easybde_select:not(:disabled)').each(function () {
			$(this).prop('checked', !$(this).is(':checked'));
		});
	});

	$(document).on('click', '#easybde_select_none', function (e) {
		e.preventDefault();
		$('.easybde_select').prop('checked', false);
		$('#easybde_select_all').prop('checked', false);
	});

	// Apply a days/hours shift to the selected rows (client side, saved later).
	$(document).on('click', '#easybde_shift', function (e) {
		e.preventDefault();

		var days = parseInt($('#easybde_shift_days').val() || 0, 10) || 0;
		var hours = parseInt($('#easybde_shift_hours').val() || 0, 10) || 0;
		if (!days && !hours) {
			$('#easybde_status').text(i18n.shift_needed);
			return;
		}

		var $selected = $('.easybde_select:checked');
		if (!$selected.length) {
			$('#easybde_status').text(i18n.none_selected);
			return;
		}

		var totalMinutes = (days * 24 + hours) * 60;
		$selected.each(function () {
			var id = $(this).data('id');
			var $input = $('input.easybde_datetime[data-id="' + id + '"]');
			var shifted = shiftDatetime($input.val(), totalMinutes);
			if (shifted) {
				$input.val(shifted);
			}
		});

		$('#easybde_status').text(i18n.shift_applied);
	});

	// Save: only rows whose date was actually changed are sent.
	$(document).on('click', '#easybde_save', function (e) {
		e.preventDefault();

		var $button = $(this);
		var changes = {};
		var count = 0;

		$('#easybde_form input.easybde_datetime:not(:disabled)').each(function () {
			var $input = $(this);
			var val = $input.val();
			if (val && val !== String($input.attr('data-original'))) {
				changes[$input.data('id')] = val;
				count++;
			}
		});

		if (!count) {
			$('#easybde_result').text(i18n.no_changes);
			return;
		}

		$button.prop('disabled', true);
		$('#easybde_result').text(i18n.saving);

		$.post(EasyBDEData.ajax_url, {
			action: 'easybde_save_dates',
			changes: changes,
			nonce: EasyBDEData.nonce
		}).done(function (resp) {
			if (resp && resp.success) {
				var failedCount = resp.data.failed ? Object.keys(resp.data.failed).length : 0;
				var message = sprintf(i18n.saved, resp.data.updated || 0, resp.data.unchanged || 0, failedCount);

				if (failedCount === 0) {
					// Reload the current page so "Current" reflects the saved dates.
					loadPosts(state.paged, message);
				} else {
					// Keep the table so the user can review the rows that failed.
					$('#easybde_result').text(message);
					$button.prop('disabled', false);
				}
			} else {
				$('#easybde_result').text(i18n.error_saving);
				$button.prop('disabled', false);
			}
		}).fail(function () {
			$('#easybde_result').text(i18n.error_saving);
			$button.prop('disabled', false);
		});
	});
})(jQuery);
