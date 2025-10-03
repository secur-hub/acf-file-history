jQuery(document).ready(function($){
    $(".bhfh-view-history").click(function(e){
        e.preventDefault();
        var $btn = $(this);
        $btn.toggleClass("bhfh-active");
        var post_id = $btn.attr("post-id");
        var field_name = $btn.closest('.acf-field').attr("data-name");
        var $results = $btn.closest('.acf-field').find('.bhfh-history-results');
        $results.toggle();
        $.ajax({
            url: bhfh_ajax.ajax_url,
            type: 'POST',
            data: { action: 'bhfh_vedi_storico', post_id: post_id, id: field_name },
            dataType: 'json',
            success: function(response){ $results.html(response.data); },
            error: function(){ $results.html("No data available."); }
        });
    });
    $(document).on('click', '.bhfh-delete-item', function(e){
        e.preventDefault();
        if(!confirm("Are you sure you want to delete this item?")) return;
        var $btn = $(this);
        var post_id = $btn.data("post-id");
        var id = $btn.data("meta-id");
        var index = $btn.data("index");
        $.ajax({
            url: bhfh_ajax.ajax_url,
            type: 'POST',
            data: { action: 'bhfh_elimina_storico', post_id: post_id, id: id, index: index },
            success: function(response){
                if(response.success){ $btn.closest('li').remove(); alert(response.data); }
                else { alert(response.data); }
            },
            error: function(){ alert("Request failed."); }
        });
    });
});