(function($){
    var EasyBDEState = {
        filter_by: 'category',
        filter_val: 0,
        paged: 1,
        max_num_pages: 1
    };

    function renderTable(rows){
        if(!rows || rows.length === 0){
            $('#easybde_controls').hide();
            $('#easybde_table_wrap').html(renderPagination() + '<p>'+EasyBDEData.i18n.no_posts+'</p>' + renderPagination());
            return;
        }
        $('#easybde_controls').show();
        var html = [];
        html.push(renderPagination());
        html.push('<form id="easybde_form"><table class="wp-list-table widefat fixed striped"><thead><tr>');
        html.push('<th style="width:30px"><input type="checkbox" id="easybde_select_all" /></th>');
        html.push('<th style="width:60px">ID</th><th>Title</th><th>Current</th><th>New date</th></tr></thead><tbody>');
        rows.forEach(function(r){
            html.push('<tr>');
            html.push('<td><input type="checkbox" class="easybde_select" data-id="'+r.ID+'" /></td>');
            html.push('<td>'+r.ID+'</td>');
            html.push('<td><a href="'+r.permalink+'" target="_blank">'+escapeHtml(r.title)+'</a></td>');
            html.push('<td>'+escapeHtml(r.post_date_display)+'</td>');
            html.push('<td><input type="datetime-local" name="date_'+r.ID+'" value="'+r.post_date+'" data-id="'+r.ID+'" class="easybde_datetime" /></td>');
            html.push('</tr>');
        });
        html.push('</tbody></table><p><button id="easybde_save" class="button button-primary">Save changes</button> <span id="easybde_result" style="margin-left:10px"></span></p></form>');
        html.push(renderPagination());
        $('#easybde_table_wrap').html(html.join(''));
    }

    function renderPagination(){
        var paged = EasyBDEState.paged || 1;
        var max   = EasyBDEState.max_num_pages || 1;
        if(max <= 1){
            return '';
        }

        var html = [];
        html.push('<div class="easybde_pagination" style="margin:12px 0; display:flex; gap:8px; align-items:center; flex-wrap:wrap;">');
        html.push('<button type="button" class="button easybde_page" data-page="' + Math.max(1, paged - 1) + '" ' + (paged <= 1 ? 'disabled' : '') + '>&laquo; Prev</button>');

        // Compact page range around current (max 7 buttons)
        var start = Math.max(1, paged - 3);
        var end   = Math.min(max, paged + 3);
        if(end - start < 6){
            start = Math.max(1, end - 6);
            end   = Math.min(max, start + 6);
        }

        if(start > 1){
            html.push('<button type="button" class="button easybde_page" data-page="1">1</button>');
            if(start > 2){
                html.push('<span style="padding:0 4px;">…</span>');
            }
        }

        for(var p = start; p <= end; p++){
            if(p === paged){
                html.push('<span class="button button-primary" style="cursor:default;">' + p + '</span>');
            } else {
                html.push('<button type="button" class="button easybde_page" data-page="' + p + '">' + p + '</button>');
            }
        }

        if(end < max){
            if(end < max - 1){
                html.push('<span style="padding:0 4px;">…</span>');
            }
            html.push('<button type="button" class="button easybde_page" data-page="' + max + '">' + max + '</button>');
        }

        html.push('<button type="button" class="button easybde_page" data-page="' + Math.min(max, paged + 1) + '" ' + (paged >= max ? 'disabled' : '') + '>Next &raquo;</button>');
        html.push('<span style="margin-left:6px; opacity:.8;">Page ' + paged + ' of ' + max + '</span>');
        html.push('</div>');
        return html.join('');
    }

    function escapeHtml(text){
        return (text || '').replace(/[&"'<>]/g, function (a) {
            return {'&':'&amp;','"':'&quot;',"'":'&#039;','<':'&lt;','>':'&gt;'}[a];
        });
    }

    function parseLocalDatetime(value){
        // expect 'YYYY-MM-DDTHH:MM'
        if(!value) return null;
        var parts = value.split('T');
        if(parts.length !== 2) return null;
        var date = parts[0].split('-');
        var time = parts[1].split(':');
        if(date.length !== 3 || time.length < 2) return null;
        var year = parseInt(date[0], 10);
        var month = parseInt(date[1], 10) - 1;
        var day = parseInt(date[2], 10);
        var hour = parseInt(time[0], 10);
        var minute = parseInt(time[1], 10);
        return new Date(year, month, day, hour, minute, 0);
    }

    function formatLocalDatetime(dt){
        if(!dt) return '';
        function pad(n){ return (n < 10 ? '0' : '') + n; }
        return dt.getFullYear() + '-' + pad(dt.getMonth() + 1) + '-' + pad(dt.getDate()) + 'T' + pad(dt.getHours()) + ':' + pad(dt.getMinutes());
    }

    function getFilterValue(){
        if(EasyBDEState.filter_by === 'author'){
            return parseInt($('#easybde_author').val() || 0, 10);
        }
        return parseInt($('#easybde_category').val() || 0, 10);
    }

    function loadPosts(page){
        EasyBDEState.paged = page || 1;
        EasyBDEState.filter_by  = $('#easybde_filter_by').val() || 'category';
        EasyBDEState.filter_val = getFilterValue();

        $('#easybde_status').text(EasyBDEData.i18n.loading);
        $.post(EasyBDEData.ajax_url, {
            action: 'easybde_load_posts',
            filter_by: EasyBDEState.filter_by,
            filter_val: EasyBDEState.filter_val,
            paged: EasyBDEState.paged,
            nonce: EasyBDEData.nonce
        }, function(resp){
            if(resp && resp.success){
                var meta = (resp.data && resp.data.meta) ? resp.data.meta : {};
                EasyBDEState.paged = meta.paged || EasyBDEState.paged;
                EasyBDEState.max_num_pages = meta.max_num_pages || 1;

                var total = meta.found_posts || 0;
                $('#easybde_status').text('Loaded ' + (resp.data.count || 0) + ' posts (page ' + EasyBDEState.paged + ' of ' + EasyBDEState.max_num_pages + ', total ' + total + ')');
                renderTable(resp.data.rows);
            } else {
                $('#easybde_status').text('Error loading posts');
            }
        });
    }

    $(document).on('change', '#easybde_filter_by', function(){
        var by = $(this).val();
        if(by === 'author'){
            $('#easybde_filter_category_wrap').hide();
            $('#easybde_filter_author_wrap').show();
        } else {
            $('#easybde_filter_author_wrap').hide();
            $('#easybde_filter_category_wrap').show();
        }
    });

    $(document).on('click', '#easybde_load', function(e){
        e.preventDefault();
        loadPosts(1);
    });

    $(document).on('click', '.easybde_page', function(e){
        e.preventDefault();
        var page = parseInt($(this).data('page') || 1, 10);
        if(!page || page < 1){
            page = 1;
        }
        loadPosts(page);
    });

    // select all
    $(document).on('change', '#easybde_select_all', function(){
        var checked = $(this).is(':checked');
        $('.easybde_select').prop('checked', checked);
    });

    $(document).on('click', '#easybde_select_invert', function(e){
        e.preventDefault();
        $('.easybde_select').each(function(){
            $(this).prop('checked', !$(this).is(':checked'));
        });
    });

    $(document).on('click', '#easybde_select_none', function(e){
        e.preventDefault();
        $('.easybde_select').prop('checked', false);
        $('#easybde_select_all').prop('checked', false);
    });

    // apply shift
    $(document).on('click', '#easybde_shift', function(e){
        e.preventDefault();
        var days  = parseInt($('#easybde_shift_days').val() || 0, 10);
        var hours = parseInt($('#easybde_shift_hours').val() || 0, 10);
        if(!days && !hours){
            alert('Enter days or hours to shift.');
            return;
        }
        var totalMinutes = (days * 24 + hours) * 60;
        $('.easybde_select:checked').each(function(){
            var id     = $(this).data('id');
            var $input = $('input.easybde_datetime[data-id="'+id+'"]');
            var curr   = parseLocalDatetime($input.val());
            if(curr){
                curr.setMinutes(curr.getMinutes() + totalMinutes);
                $input.val(formatLocalDatetime(curr));
            }
        });
        $('#easybde_result').text('Shift applied to selected rows');
    });

    $(document).on('click', '#easybde_save', function(e){
        e.preventDefault();
        var changes = {};
        $('#easybde_form input[type="datetime-local"]').each(function(){
            var id  = $(this).data('id');
            var val = $(this).val();
            changes[id] = val;
        });
        $('#easybde_result').text('Saving...');
        $.post(EasyBDEData.ajax_url, {action:'easybde_save_dates', changes:changes, nonce:EasyBDEData.nonce}, function(resp){
            if(resp && resp.success){
                var failedCount = resp.data.failed ? Object.keys(resp.data.failed).length : 0;
                $('#easybde_result').text('Updated: ' + resp.data.updated + ' | Failed: ' + failedCount);
            } else {
                $('#easybde_result').text('Error saving');
            }
        });
    });
})(jQuery);
