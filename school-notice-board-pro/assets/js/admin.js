(function($){
    var $wrap = $('#snbp-preview .snbp-wrap');
    var $form = $('#snbp-form');
    if(!$wrap.length){ initTabs(); return; }

    function field(name){ return $form.find('[name="snbp_settings['+name+']"]'); }
    var palettes = {
        royal:   {accent:'#2563eb', accent_2:'#06b6d4', btn_color:'#16a34a', badge_color:'#f43f5e'},
        sunrise: {accent:'#f97316', accent_2:'#facc15', btn_color:'#ea580c', badge_color:'#be123c'},
        emerald: {accent:'#059669', accent_2:'#38bdf8', btn_color:'#0f766e', badge_color:'#7c3aed'},
        candy:   {accent:'#db2777', accent_2:'#8b5cf6', btn_color:'#7c3aed', badge_color:'#f59e0b'}
    };
    function setGroup(prefix, val){
        var cls = ($wrap.attr('class')||'').split(/\s+/).filter(function(c){ return c && c.indexOf(prefix)!==0; });
        cls.push(prefix+val);
        $wrap.attr('class', cls.join(' '));
    }
    function flag(cls, on){ $wrap.toggleClass(cls, !!on); }

    function update(){
        var pal = palettes[field('palette').val()] || {
            accent: field('accent').val(),
            accent_2: field('accent_2').val(),
            btn_color: field('btn_color').val(),
            badge_color: field('badge_color').val()
        };
        $wrap[0].style.setProperty('--snbp-accent', pal.accent);
        $wrap[0].style.setProperty('--snbp-accent-2', pal.accent_2);
        $wrap[0].style.setProperty('--snbp-view',   pal.btn_color);
        $wrap[0].style.setProperty('--snbp-new',    pal.badge_color);
        $wrap[0].style.setProperty('--snbp-radius', (parseInt(field('radius').val(),10)||0)+'px');

        setGroup('snbp-style-', field('style_preset').val());
        setGroup('snbp-display-', field('display_mode').val());
        setGroup('snbp-density-', field('density').val());
        setGroup('snbp-surface-', field('surface_style').val());
        setGroup('snbp-btn-',   field('btn_style').val());
        setGroup('snbp-effect-', field('button_effect').val());
        setGroup('snbp-font-',  field('font_family').val());
        setGroup('snbp-anim-',  field('badge_anim').val());
        setGroup('snbp-badge-', field('badge_style').val());
        setGroup('snbp-mobile-', field('mobile_layout').val());

        flag('snbp-zebra',     field('zebra').is(':checked'));
        flag('snbp-hover',     field('hover').is(':checked'));
        flag('snbp-upper',     field('uppercase_head').is(':checked'));
        flag('snbp-hide-sl',   !field('show_sl').is(':checked'));
        flag('snbp-hide-date', !field('show_date').is(':checked'));
        flag('snbp-no-icon',   !field('show_icon').is(':checked'));
        $wrap.find('tbody tr:first').toggleClass('snbp-featured', field('feature_first').is(':checked'));

        var dm = field('dark_mode').val();
        flag('snbp-dark', dm==='on');
        flag('snbp-auto', dm==='auto');

        var $head = $wrap.find('.snbp-board-head');
        $head.toggle(field('show_header').is(':checked'));
        $head.attr('class', ($head.attr('class')||'').split(/\s+/).filter(function(c){ return c && c.indexOf('snbp-head-')!==0; }).join(' ') + ' snbp-head-' + field('header_style').val());
        $wrap.find('.snbp-head-copy h2').text(field('board_title').val() || 'School Notices');
        $wrap.find('.snbp-head-copy p').text(field('board_subtitle').val() || '');

        var badgeText = field('badge_text').val() || 'NEW';
        $wrap.find('.snbp-new').text(badgeText);

        var label = field('btn_label').val() || 'View PDF';
        $wrap.find('.snbp-btn').each(function(){
            var $b=$(this), $svg=$b.children('svg');
            $b.text(label);
            if($svg.length) $b.prepend($svg);
        });

        $wrap.find('.snbp-th-sl').text(field('col_sl').val()||'SL');
        $wrap.find('.snbp-th-subject').text(field('col_subject').val()||'Subject');
        $wrap.find('.snbp-th-date').text(field('col_date').val()||'Date Published');
        $wrap.find('.snbp-th-link').text(field('col_link').val()||'Link');
        $wrap.find('.snbp-all').text(field('all_label').val()||'View All Notices');
        $wrap.find('.snbp-search span').text(field('search_label').val()||'Search notices');
        $wrap.find('.snbp-search input').attr('placeholder', field('search_placeholder').val()||'Search by subject...');
        $wrap.find('.snbp-select-control').eq(0).find('span').text(field('filter_label').val()||'Filter:');
        $wrap.find('.snbp-select-control').eq(1).find('span').text(field('sort_label').val()||'Sort:');
        $wrap.find('.snbp-summary').toggle(field('show_count').is(':checked'));
        $wrap.find('.snbp-search').toggle(field('show_search').is(':checked'));
        $wrap.find('.snbp-select-control').eq(0).toggle(field('show_filter').is(':checked'));
        $wrap.find('.snbp-select-control').eq(1).toggle(field('show_sort').is(':checked'));
    }

    $('.snbp-color').wpColorPicker({
        change: function(){ setTimeout(update, 30); },
        clear:  function(){ setTimeout(update, 30); }
    });
    $form.on('input change', 'select, input, textarea', update);
    update();
    initTabs();

    function initTabs(){
        $('.snbp-tab').on('click', function(e){
            e.preventDefault();
            var t=$(this).data('tab');
            $('.snbp-tab').removeClass('nav-tab-active');
            $(this).addClass('nav-tab-active');
            $('.snbp-panel').hide();
            $('#snbp-panel-'+t).show();
        });
    }
})(jQuery);
