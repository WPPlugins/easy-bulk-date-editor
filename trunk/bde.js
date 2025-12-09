(function($){
    function renderTable(rows){
        if(!rows || rows.length === 0){
            $('#easybde_controls').hide();
            $('#easybde_table_wrap').html('<p>'+EasyBDEData.i18n.no_posts+'</p>');
            return;
        }
        $('#easybde_controls').show();
        var html = [];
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
        $('#easybde_table_wrap').html(html.join(''));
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

    $(document).on('click', '#easybde_load', function(e){
        e.preventDefault();
        var cat = $('#easybde_category').val();
        $('#easybde_status').text(EasyBDEData.i18n.loading);
        $.post(EasyBDEData.ajax_url, {action:'easybde_load_posts', cat:cat, nonce:EasyBDEData.nonce}, function(resp){
            if(resp && resp.success){
                $('#easybde_status').text('Loaded ' + resp.data.count + ' posts');
                renderTable(resp.data.rows);
            } else {
                $('#easybde_status').text('Error loading posts');
            }
        });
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
