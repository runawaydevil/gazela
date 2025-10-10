/* Bundle: browse */
/* Generated: 2025-10-10T00:52:57.424Z */
/* Environment: development */

/* File: browse.js */
"use strict";

async function show_downloads_load(tid, page) {
    let e = document.getElementById('downloads_' + tid);
    e.innerHTML = '<h4>Loading...</h4>';
    e.classList.remove('hidden');
    const response = await fetch(
        'torrents.php?action=downloadlist&page=' + page + '&torrentid=' + tid,
    );
    const data = await response.json();
    e.innerHTML = data.html;
    if (data.pages > 1) {
        Array.from(document.getElementsByClassName('pager-link')).forEach((p) => {
            const page = p.innerHTML;
            if (page != data.page) {
                p.addEventListener('click', () => {
                    show_downloads(tid, page);
                });
            }
        });
    }
}

async function show_filelist_load(div) {
    div.innerHTML = '<h4>Loading...</h4>';
    div.classList.remove('hidden');
    const response = await fetch(
        'torrents.php?action=filelist&id=' + div.id.replace('files_', '')
    );
    div.innerHTML = await response.json();
}

async function show_snatches_load(tid, page) {
    let e = document.getElementById('snatches_' + tid);
    e.innerHTML = '<h4>Loading...</h4>';
    e.classList.remove('hidden');
    const response = await fetch(
        'torrents.php?action=snatchlist&page=' + page + '&torrentid=' + tid,
    );
    const data = await response.json();
    e.innerHTML = data.html;
    if (data.pages > 1) {
        Array.from(document.getElementsByClassName('pager-link')).forEach((p) => {
            const page = p.innerHTML;
            if (page != data.page) {
                p.addEventListener('click', () => {
                    show_snatches(tid, page);
                });
            }
        });
    }
}

async function show_seeders_load(tid, page) {
    let e = document.getElementById('peers_' + tid);
    e.innerHTML = '<h4>Loading...</h4>';
    e.classList.remove('hidden');
    let response = await fetch(
        'torrents.php?action=peerlist&page=' + page + '&torrentid=' + tid,
    );
    const data = await response.json();
    e.innerHTML = data.html;
    if (data.pages > 1) {
        Array.from(document.getElementsByClassName('pager-link')).forEach((p) => {
            const page = p.innerHTML;
            if (page != data.page) {
                p.addEventListener('click', () => {
                    show_seeders(tid, page);
                });
            }
        });
    }
}

function show_downloads(tid, Page) {
    if (Page > 0) {
        show_downloads_load(tid, Page);
    } else {
        let e = document.getElementById('downloads_' + tid);
        if (!e.classList.contains('hidden')) {
            e.classList.add('hidden');
        } else if (e.innerHTML === '') {
            show_downloads_load(tid, 1);
        } else {
            e.classList.remove('hidden');
        }
    }
    document.getElementById('viewlog_' + tid).classList.add('hidden');
    document.getElementById('peers_' + tid).classList.add('hidden');
    document.getElementById('snatches_' + tid).classList.add('hidden');
    document.getElementById('files_' + tid).classList.add('hidden');
    let r = document.getElementById('reported_' + tid);
    if (r) {
        r.classList.add('hidden');
    }
}

function show_snatches(tid, Page) {
    if (Page > 0) {
        show_snatches_load(tid, Page);
    } else {
        let e = document.getElementById('snatches_' + tid);
        if (!e.classList.contains('hidden')) {
            e.classList.add('hidden');
        } else if (e.innerHTML === '') {
            show_snatches_load(tid, 1);
        } else {
            e.classList.remove('hidden');
        }
    }
    document.getElementById('viewlog_' + tid).classList.add('hidden');
    document.getElementById('peers_' + tid).classList.add('hidden');
    document.getElementById('downloads_' + tid).classList.add('hidden');
    document.getElementById('files_' + tid).classList.add('hidden');
    let r = document.getElementById('reported_' + tid);
    if (r) {
        r.classList.add('hidden');
    }
}

function show_seeders(tid, Page) {
    if (Page > 0) {
        show_seeders_load(tid, Page);
    } else {
        let e = document.getElementById('peers_' + tid);
        if (!e.classList.contains('hidden')) {
            e.classList.add('hidden');
        } else if (e.innerHTML === '') {
            show_seeders_load(tid, 1);
        } else {
            e.classList.remove('hidden');
        }
    }
    document.getElementById('viewlog_' + tid).classList.add('hidden');
    document.getElementById('snatches_' + tid).classList.add('hidden');
    document.getElementById('downloads_' + tid).classList.add('hidden');
    document.getElementById('files_' + tid).classList.add('hidden');
    let r = document.getElementById('reported_' + tid);
    if (r) {
        r.classList.add('hidden');
    }
}

async function show_logs(tid) {
    let e = document.getElementById('viewlog_' + tid);
    if (e.innerHTML === '') {
        const response = await fetch(
            'torrents.php?action=viewlog&torrentid=' + tid
        );
        e.innerHTML = await response.text();
    }
    if (e.classList.contains('hidden')) {
        e.classList.remove('hidden');
    } else {
        e.classList.add('hidden');
    }
    document.getElementById('peers_' + tid).classList.add('hidden');
    document.getElementById('snatches_' + tid).classList.add('hidden');
    document.getElementById('downloads_' + tid).classList.add('hidden');
    document.getElementById('files_' + tid).classList.add('hidden');
    let r = document.getElementById('reported_' + tid);
    if (r) {
        r.classList.add('hidden');
    }
}

function show_filelist(tid) {
    let div = document.getElementById('files_' + tid);
    if (div.innerHTML === '') {
        show_filelist_load(div);
    } else if (div.classList.contains('hidden')) {
        div.classList.remove('hidden');
    } else {
        div.classList.add('hidden');
    }
    document.getElementById('viewlog_' + tid).classList.add('hidden');
    document.getElementById('peers_' + tid).classList.add('hidden');
    document.getElementById('snatches_' + tid).classList.add('hidden');
    document.getElementById('downloads_' + tid).classList.add('hidden');
    let r = document.getElementById('reported_' + tid);
    if (r) {
        r.classList.add('hidden');
    }
}

function show_reported(tid) {
    document.getElementById('files_' + tid).classList.add('hidden');
    document.getElementById('viewlog_' + tid).classList.add('hidden');
    document.getElementById('peers_' + tid).classList.add('hidden');
    document.getElementById('snatches_' + tid).classList.add('hidden');
    document.getElementById('downloads_' + tid).classList.add('hidden');
    let r = document.getElementById('reported_' + tid);
    if (r.classList.contains('hidden')) {
        r.classList.remove('hidden');
    } else {
        r.classList.add('hidden');
    }
}

function add_tag(tag) {
    if ($('#tags').raw().value == "") {
        $('#tags').raw().value = tag;
    } else {
        $('#tags').raw().value = $('#tags').raw().value + ", " + tag;
    }
}

/**
 * @param {Event} event
 */
function openAll(event) {
    // we check individual keyCodes for dealing with macOS X weirdness
    // otherwise, can just check for ctrlKey or metaKey
    // http://stackoverflow.com/a/3922353
    return (
        event.keyCode == 91 // WebKit (left apple)
        || event.keyCode == 93 // WebKit (right apple)
        || event.keyCode == 224 // Firefox
        || event.keyCode == 17 // Opera
    ) || (event.ctrlKey || event.metaKey);
}

function toggle_group(groupid, link, event) {
    let showRow = true;
    let clickedRow = link;
    while (clickedRow.nodeName != 'TR') {
        clickedRow = clickedRow.parentNode;
    }
    let group_rows = clickedRow.parentNode.children;
    let showing = link.parentNode.classList.contains('show_torrents');

    const allGroups = openAll(event);

    let releaseType = null;
    if (allGroups) {
        for (const className of clickedRow.classList) {
            if (className.startsWith('releases_')) {
                releaseType = className;
                break;
            }
        }
    }

    for (let i = 0; i < group_rows.length; i++) {
        let row = $(group_rows[i]);
        if (row.has_class('colhead_dark')) {
            continue;
        }
        if (row.has_class('colhead')) {
            continue;
        }
        if (row.has_class('torrent')) {
            continue; // Prevents non-grouped torrents from disappearing when collapsing all groups
        }

        // we have groupid_#_header so as to not break the toggle_edition logic
        if (!(
            (allGroups && (releaseType === null || row[0].classList.contains(releaseType)))
            || (row.has_class('groupid_' + groupid) || row.has_class('groupid_' + groupid + '_header'))
        )) {
            continue;
        }

        if (row.has_class('group')) {
            let section = (location.pathname.search('/artist.php$') !== -1) 
                ? 'in this release type.'
                : 'on this page.';
            let tooltip = showing
                ? 'Collapse this group. Hold [Command] <em>(Mac)</em> or [Ctrl] <em>(PC)</em> while clicking to collapse all groups '+section
                : 'Expand this group. Hold [Command] <em>(Mac)</em> or [Ctrl] <em>(PC)</em> while clicking to expand all groups '+section;
            $('a.show_torrents_link', row).updateTooltip(tooltip);
            $('a.show_torrents_link', row).raw().parentNode.className = (showing) ? 'hide_torrents' : 'show_torrents';
        } else {
            if (!showing) {
                row.ghide();
            } else {
                // show the row depending on whether the edition it's in is collapsed or not
                if (row.has_class('edition')) {
                    row.gshow();
                    showRow = ($('a', row.raw()).raw().innerHTML != '+');
                } else {
                    if (showRow) {
                        row.gshow();
                    } else {
                        row.ghide();
                    }
                }
            }
        }
    }

    event.preventDefault();
}

function toggle_edition(groupid, editionid, lnk, event) {
    let clickedRow = lnk;
    while (clickedRow.nodeName != 'TR') {
        clickedRow = clickedRow.parentNode;
    }
    let showing = $(clickedRow).nextElementSibling().has_class('hidden');

    const allEditions = openAll(event);

    let group_rows = $('tr.groupid_' + groupid);
    for (let i = 0; i < group_rows.results(); i++) {
        let row = $(group_rows.raw(i));
        if (row.has_class('edition') && (allEditions || row.raw(0) == clickedRow)) {
            let tooltip = showing
                ? 'Collapse this edition. Hold [Command] <em>(Mac)</em> or [Ctrl] <em>(PC)</em> while clicking to collapse all editions in this torrent group.'
                : 'Expand this edition. Hold [Command] <em>(Mac)</em> or [Ctrl] <em>(PC)</em> while clicking to expand all editions in this torrent group.';
            $('a', row).raw().innerHTML = (showing) ? '&minus;' : '+';
            $('a', row).updateTooltip(tooltip);
            continue;
        }
        if (allEditions || row.has_class('edition_' + editionid)) {
            if (showing && !row.has_class('torrentdetails')) {
                row.gshow();
            } else {
                row.ghide();
            }
        }
    }

    event.preventDefault();
}

function toggleTorrentSearch(mode) {
    if (mode == 0) {
        let link = $('#ft_toggle').raw();
        $('#ft_container').gtoggle();
        if (link.textContent.substr(0, 4) == 'Hide') {
            link.innerHTML = 'Show search form';
            $('#ft_type').ghide();
        } else {
            link.innerHTML = 'Hide search form';
            $('#ft_type').gshow();
        }
    }
    if (mode == 'basic') {
        $('.fti_advanced').disable();
        $('.fti_basic').enable();
        $('.ftr_advanced').ghide(true);
        $('.ftr_basic').gshow();
        $('#ft_type').attr('onclick', "return toggleTorrentSearch('advanced')");
        $('#ft_type').raw().innerHTML = 'Switch to advanced';
        $('#ft_action').attr('value', mode);
    } else if (mode == 'advanced') {
        $('.fti_advanced').enable();
        $('.fti_basic').disable();
        $('.ftr_advanced').gshow();
        $('.ftr_basic').ghide();
        $('#ft_type').attr('onclick', "return toggleTorrentSearch('basic')");
        $('#ft_type').raw().innerHTML = 'Switch to basic';
        $('#ft_action').attr('value', mode);
    }
    return false;
}

let ArtistFieldCount = 1;

function AddArtistField() {
    if (ArtistFieldCount >= 100) {
        return;
    }
    let mapping = {
        1: 0,
        2: 1,
        4: 2,
        5: 3,
        6: 4,
        3: 5,
        7: 6,
        8: 7,
    };
    let selected = mapping[$("#AddArtists select:last-child").val()];
    let x = $('#AddArtists').raw();
    x.appendChild(document.createElement("br"));
    let ArtistField = document.createElement("input");
    ArtistField.type = "text";
    ArtistField.name = "aliasname[]";
    ArtistField.size = "17";
    x.appendChild(ArtistField);
    x.appendChild(document.createTextNode(' '));
    let role = document.createElement("select");
    role.name = "importance[]";
    role.innerHTML = '<option value="1">Main</option><option value="2">Guest</option><option value="4">Composer</option><option value="5">Conductor</option><option value="6">DJ / Compiler</option><option value="3">Remixer</option><option value="7">Producer</option><option value="8">Arranger</option>';
    role.selectedIndex = selected;
    x.appendChild(role);
    if ($("#artist").data("gazelle-autocomplete")) {
        $(ArtistField).live('focus', () => {
            $(ArtistField).autocomplete({
                serviceUrl : 'artist.php?action=autocomplete'
            });
        });
    }
    ArtistFieldCount++;
}

let coverFieldCount = 0;
let hasCoverAddButton = false;

function addCoverField() {
    if (coverFieldCount >= 100) {
        return;
    }
    let x = $('#add_cover').raw();
    x.appendChild(document.createElement("br"));
    let field = document.createElement("input");
    field.type = "text";
    field.name = "image[]";
    field.placeholder = "URL";
    x.appendChild(field);
    x.appendChild(document.createTextNode(' '));
    let summary = document.createElement("input");
    summary.type = "text";
    summary.name = "summary[]";
    summary.placeholder = "Summary";
    x.appendChild(summary);
    coverFieldCount++;

    if (!hasCoverAddButton) {
        x = $('#add_covers_form').raw();
        field = document.createElement("input");
        field.type = "submit";
        field.value = "Add";
        x.appendChild(field);
        hasCoverAddButton = true;
    }
}

function ToggleEditionRows() {
    $('#edition_title').gtoggle();
    $('#edition_label').gtoggle();
    $('#edition_catalogue').gtoggle();
}

async function add_to_collage() {
    let field = document.forms['add-to-collage'].elements;
    let form  = new FormData();
    form.append('auth', document.body.dataset.auth);
    form.append('name', field['collage_ref'].value);
    form.append('entry_id', Number(field['entryid'].value));
    form.append('collage_id', field['collage-select'] === undefined
        ? 0
        : Number(field['collage-select'].value));
    let add = document.getElementById('add-result');
    add.innerHTML = '...';
    const response = await fetch(
        'collages.php?action=ajax_add', {
            'method': "POST",
            'body': form,
        }
    );
    const data = await response.json();
    add.innerHTML = (data.status === 'success')
        ? 'Added to <b>' + data.response.link + '</b>'
        : 'Failed to add! (' + data.error + ')';
}

document.addEventListener('DOMContentLoaded', () => {
    let button = document.getElementById('collage-add');
    if (button) {
        button.addEventListener('click', () => {
            add_to_collage();
        })
    }

    Array.from(document.querySelectorAll('.request-reseed')).forEach((reseed) => {
        reseed.addEventListener('click', (e) => {
            if (!confirm(
                'Are you sure you want to request a re-seed of this torrent?'
            )) {
                e.preventDefault();
            }
        });
    });

    Array.from(document.querySelectorAll('.view-filelist')).forEach((view) => {
        view.addEventListener('click', (e) => {
            show_filelist(view.parentNode.dataset.id);
            e.preventDefault();
        });
    });
    Array.from(document.querySelectorAll('.view-riplog')).forEach((view) => {
        view.addEventListener('click', (e) => {
            show_logs(view.parentNode.dataset.id);
            e.preventDefault();
        });
    });
    Array.from(document.querySelectorAll('.view-download')).forEach((view) => {
        view.addEventListener('click', (e) => {
            show_downloads(view.parentNode.dataset.id);
            e.preventDefault();
        });
    });
    Array.from(document.querySelectorAll('.view-report')).forEach((view) => {
        view.addEventListener('click', (e) => {
            show_reported(view.parentNode.dataset.id);
            e.preventDefault();
        });
    });
    Array.from(document.querySelectorAll('.view-seeder')).forEach((view) => {
        view.addEventListener('click', (e) => {
            show_seeders(view.parentNode.dataset.id);
            e.preventDefault();
        });
    });
    Array.from(document.querySelectorAll('.view-snatch')).forEach((view) => {
        view.addEventListener('click', (e) => {
            show_snatches(view.parentNode.dataset.id);
            e.preventDefault();
        });
    });
});


/* File: sort.js */
var sortableTable;
$(function () {

    // tips/notes:
    // In HTML add data-sorter="false" to table headings (TH) that should not be sorted
    // or add data-sorter="myParser" to THs that require a custom parser

    // sorts dates placed in the title attribute of a td
    $.tablesorter.addParser({
        id: 'relativeTime',
        is: function () {
            return false;
        },
        format: function (str, table, td) {
            return td.title;
        },
        type: 'text'
    });

    // sort to ignore (English) articles
    // add data-sorter="ignoreArticles" to THs
    $.tablesorter.addParser({
        id: 'ignoreArticles',
        $format: $.tablesorter.getParserById('text').format,
        articlesRegEx: /^(?:the\s|a\s|an\s)/i,
        is: function () {
            return false;
        },
        format: function (s, table) {
            return this.$format((s || '').replace(this.articlesRegEx, ''), table);
        },
        type: 'text'
    });

    sortableTable = {
        container: $('#manage_collage_table'),
        form: $('#drag_drop_collage_form'),
        serialInput: $('#drag_drop_collage_sort_order'),
        check: $('#check_all'),
        counter: function () {
            var x = 10;
            $('input.sort_numbers').each(function () {
                this.value = x;
                x += 10;
            });
            this.serializer();
        },
        color: function () {
            var i = 0, css;
            $('tr.drag').each(function () {
                css = i % 2 === 0 ? ['rowa', 'rowb'] : ['rowb', 'rowa'];
                $(this).removeClass(css[0]).addClass(css[1]);
                i++;
            });
        },
        serializer: function () {
            this.serialInput.val(this.container.sortable('serialize'));
        },
        save: function () {
            sortableTable.form.submit();
        },
        widthFix: function (e, row) {
            row.children('td').each(function () {
                $(this).width($(this).width());
            });
            return row;
        },
        init: function () {
            $('.drag_drop_save').removeClass('hidden');

            this.noteToggle();
            this.draggable();
            this.tableSorter();

            if (this.check.length !== 0) {
                this.checks();
            } else {
                $('.save_sortable_collage').click(sortableTable.save);
            }
        },
        draggable: function () {
            this.container.sortable({
                items: '.drag',
                axis: 'y',
                containment: '.thin',
                forcePlaceholderSize: true,
                helper: sortableTable.widthFix,
                stop: sortableTable.postSort
            });
        },
        tableSorter: function () {
            this.container.tablesorter({
                cssHeader: 'headerSort',
                cssDesc: 'headerSortUp',
                cssAsc: 'headerSortDown',
                textExtraction: sortableTable.extractor
            }).on('sortEnd', sortableTable.postSort);
        },
        extractor: function (node) {
            return node.textContent || node.innerText;
        },
        postSort: function () {
            sortableTable.color();
            sortableTable.counter();
        },
        noteToggle: function () {
            var span = $('<a href="#" class="brackets tooltip" title="Toggle note">Hide</a>').click(function (e) {
                e.preventDefault();
                $('#drag_drop_textnote > :first-child').toggle();
                var $this = $(this);
                $this.text($this.text() === 'Hide' ? 'Show' : 'Hide');
            });
            $('#sorting_head').append(' ', span);
        },
        checks: function () {
            this.check.on('click', 'input', function () {
                var s = this.checked ?
                        'td.center :checkbox:not(:checked)' :
                        'td.center :checked';
                $(s).click();
            }).find('span').html('<input type="checkbox" />');

            this.container.on('click', 'td > :checkbox', function () {
                $(this).parents('tr').toggleClass('row_checked');
            }).on('dblclick', 'tr.drag', function () {
                $(this).find(':checkbox').click();
            });
        }
    };
    sortableTable.init();
});


/* File: collage.js */
/* global tooltip_delay */

"use strict";

function checkCollageCats(value) {
    let e = document.getElementsByClassName('collagecat');
    for (let i = 0; i < e.length; i++) {
        e[i].checked = value;
    }
}

function invertCollageCats() {
    let e = document.getElementsByClassName('collagecat');
    for (let i = 0; i < e.length; i++) {
        e[i].checked = !e[i].checked;
    }
}

async function CollageSubscribe(id) {
    await fetch(
        "userhistory.php?action=collage_subscribe&collageid=" + id
        + "&auth=" + document.body.dataset.auth
    );
    let subscribeLink = document.getElementById("subscribelink" + id);
    if (subscribeLink) {
        subscribeLink.firstChild.nodeValue = 
            (subscribeLink.firstChild.nodeValue.charAt(0) == 'U')
            ? "Subscribe"
            : "Unsubscribe";
    }
}

let collageShow = {
    pg:0,
    pages:false,
    wrap:false,
    init:function(collagePages) {
        this.wrap = document.getElementById('coverart');
        this.pages = collagePages;
        this.max = this.pages.length - 1;
    },
    selected:function() {
        return $('.linkbox .selected').raw();
    },
    createUL:function(data) {
        let ul = document.createElement('ul');
        $(ul).add_class('collage_images');
        ul.id = 'collage_page' + this.pg;
        $(ul).html(data);
        if ($.fn.tooltipster) {
            $('.tooltip_interactive', ul).tooltipster({
                interactive: true,
                interactiveTolerance: 500,
                delay: tooltip_delay,
                updateAnimation: false,
                maxWidth: 400
            });
        } else {
            $('.tooltip_interactive', ul).each(function() {
                if ($(this).data('title-plain')) {
                    $(this).attr('title', $(this).data('title-plain')).removeData('title-plain');
                }
            });
        }
        this.wrap.appendChild(ul);
        return ul;
    },
    page:function(num, el) {
        this.pg = num;

        let ul = $('#collage_page' + num).raw();
        if (!ul) {
            let covers = this.pages[num];
            if (covers) {
                ul = this.createUL(covers);
            }
        }

        $('.collage_images').ghide();
        $(ul).gshow();

        let s = this.selected();
        if (s) {
            $(s).remove_class('selected');
        }

        if (el) {
            $(el.parentNode).add_class('selected');
        }
        else {
            $('#pagelink' + this.pg).add_class('selected');
        }

        // Toggle the page number links
        let first = (this.max - this.pg < 2)
            ? Math.max(0, this.pg - 2)
            : Math.max(this.max - 4, 0);
        let last = Math.min(first + 4, this.max);
        for (let i = 0; i < first; i++) {
            $('#pagelink' + i).ghide();
        }
        for (let i = first; i <= last; i++) {
            $('#pagelink' + i).gshow();
        }
        for (let i = last + 1; i <= this.max; i++) {
            $('#pagelink' + i).ghide();
        }

        // Toggle the first, prev, next, and last links
        if (this.pg > 0) {
            $('#prevpage').remove_class('invisible');
        } else {
            $('#prevpage').add_class('invisible');
        }
        if (this.pg > 1) {
            $('#firstpage').remove_class('invisible');
        } else {
            $('#firstpage').add_class('invisible');
        }
        if (this.pg < this.max) {
            $('#nextpage').remove_class('invisible');
        } else {
            $('#nextpage').add_class('invisible');
        }
        if (this.pg < this.max - 1) {
            $('#lastpage').remove_class('invisible');
        } else {
            $('#lastpage').add_class('invisible');
        }

        // Toggle the bar
        if ((last == this.max) && (this.pg != this.max)) {
            $('#nextbar').gshow();
        } else {
            $('#nextbar').ghide();
        }
    },
    nextPage:function() {
        this.pg = this.pg < this.max ? this.pg + 1 : this.pg;
        this.pager();
    },
    prevPage:function() {
        this.pg = this.pg > 0 ? this.pg - 1 : this.pg;
        this.pager();
    },
    pager:function() {
        this.page(this.pg, $('#pagelink' + this.pg).raw().firstChild);
    }
};

document.addEventListener('DOMContentLoaded', () => {
    let all = document.getElementById('cat-all');
    if (all) {
        all.addEventListener('click', () => {
            checkCollageCats(true);
        });
    }

    let none = document.getElementById('cat-none');
    if (none) {
        none.addEventListener('click', () => {
            checkCollageCats(false);
        });
    }

    let inv = document.getElementById('cat-invert');
    if (inv) {
        inv.addEventListener('click', () => {
            invertCollageCats();
        });
    }
});


/* File: requests.js */
/* global byte_format, error_message, ratio, save_message */

"use strict";

(function() {
    const DETAIL_PAGE = 1;
    const VOTE_PAGE   = 2;

    async function add_bounty(source, requestid, amount, votecount, upload, download, rr) {
        if (amount > 100 * 1024 * 1024 && amount > 0.3 * (upload - rr * download)) {
            if (!confirm(
                'This vote is more than 30% of your buffer. Please confirm that you wish to place this large of a vote.'
            )) {
                return false;
            }
        }

        let response = await fetch('requests.php?action=takevote&id=' + requestid
            + '&auth=' + document.body.dataset.auth + '&amount=' + amount
            );
        let data = await response.json();
        if (data.status === 'bankrupt') {
            error_message("You do not have sufficient upload credit to add "
                + byte_format(amount, 0) + " to this request"
            );
            return;
        }
        if (data.status === 'missing') {
            error_message("Cannot find this request");
            return;
        }
        if (data.status === 'filled') {
            error_message("This request has already been filled");
            return;
        } else if (data.status !== 'success') {
            error_message("Error on saving request vote. Please try again later.");
            return;
        }

        let vote_id = false;
        if (source === DETAIL_PAGE) {
            document.getElementById('button').disabled = true;
            document.getElementById('formatted_bounty').innerHTML = byte_format(data.bounty);
            document.getElementById('new_bounty').innerHTML = byte_format(amount, 0);
            const tax_rate = document.getElementById('request_tax').value;
            const final    = amount * (1 - tax_rate);
            save_message(
                "Your vote of " + byte_format(amount, 0)
                + (tax_rate > 0
                    ?  ", adding a " + byte_format(final, 0) + " bounty,"
                    :  ''
                )
                + ' has been added'
            );
            vote_id = 'votecount';
        } else {
            let vote_link = document.querySelector('[data-id="' + data.id + '"]');
            vote_link.onClick = null;
            vote_link.innerHTML = '✓';
            vote_link.classList.remove('brackets');
            vote_id = 'vote_count_' + data.id;
        }
        document.getElementById(vote_id).textContent = data.total.toLocaleString('en-US');
    }

    function recalculate_bounty() {
        const box_val = document.getElementById('amount_box').value;
        const unit    = document.getElementById("unit");
        const mul     = unit.options[unit.selectedIndex].value == 'mb' ? 1024 ** 2 : 1024 ** 3;
        const amt     = Math.floor(box_val * mul);

        const current_upload_val = document.getElementById('current_uploaded').value;
        let bounty_after_tax     = document.getElementById('bounty_after_tax');
        let new_bounty           = document.getElementById('new_bounty');
        let new_uploaded         = document.getElementById('new_uploaded');
        let button               = document.getElementById('button');

        if (amt > current_upload_val) {
            new_uploaded.innerHTML     = "You can't afford that request!";
            new_bounty.innerHTML       = "0 MiB";
            bounty_after_tax.innerHTML = "0 MiB";
            button.disabled            = true;
            return;
        }

        new_uploaded.innerHTML     = byte_format(current_upload_val - amt, 2);
        new_bounty.innerHTML       = byte_format(amt, 2);
        bounty_after_tax.innerHTML = byte_format(
            amt * (1 - document.getElementById("request_tax").value),
            4
        );
        document.getElementById('amount').value = amt;
        document.getElementById('new_ratio').innerHTML = ratio(
            current_upload_val - amt,
            document.getElementById('current_downloaded').value
        );
        button.disabled = false;
    }

    function artist_add() {
        const total = document.getElementsByName('artists[]').length;
        if (total >= 200) {
            return;
        }

        let artistList = document.getElementById('artistfields');
        artistList.appendChild(document.createElement('br'));

        let field    = document.createElement('input');
        field.type   = 'text';
        field.id     = 'artist_' + total;
        field.name   = 'artists[]';
        field.size   = 45;
        field.onblur = check_various_artists;
        artistList.appendChild(field);
        if (document.getElementById('artist_0').dataset.gazelleAutocomplete) {
            field.setAttribute('data-gazelle-autocomplete', 'true');
            $("#artist_" + total).autocomplete({
                deferRequestBy: 300,
                serviceUrl : 'artist.php?action=autocomplete'
            });
        }

        artistList.appendChild(document.createTextNode('\n'));
        let role   = document.createElement('select');
        role.options[0] = new Option('Main', '1');
        role.options[1] = new Option('Guest', '2');
        role.options[2] = new Option('Composer', '4');
        role.options[3] = new Option('Conductor', '5');
        role.options[4] = new Option('DJ / Compiler', '6');
        role.options[5] = new Option('Remixer', '3');
        role.options[6] = new Option('Producer', '7');
        role.options[7] = new Option('Arranger', '8');
        role.id    = 'importance_' + total;
        role.name  = 'importance[]';
        role.value = document.getElementById('importance_' + (total - 1)).value;
        artistList.appendChild(role);
    }

    function artist_remove() {
        if (document.getElementsByName('artists[]').length === 1) {
            return;
        }
        let artistList = document.getElementById('artistfields');
        while (artistList.lastChild.tagName !== "INPUT") { // <select>
            artistList.removeChild(artistList.lastChild);
        }
        artistList.removeChild(artistList.lastChild); // <input>
        artistList.removeChild(artistList.lastChild); // <br>
    }

    function check_various_artists() {
        let shown = false;
        Array.from(document.getElementsByName('artists[]')).forEach((input) => {
            if (input.value.toLowerCase().trim().match(/^va(rious(\s?a(rtists?)))?$/)) {
                document.getElementById('vawarning').classList.remove('hidden');
                shown = true;
                return;
            }
        });
        if (!shown) {
            document.getElementById('vawarning').classList.add('hidden');
        }
    }

    function init_category_form() {
        const cat = document.getElementById('categories').selectedOptions[0].value;
        if (cat == "Music") {
            ['artist', 'bitrates', 'cataloguenumber', 'formats', 'media', 'oclc',
                'recordlabel', 'releasetypes', 'year'
            ].forEach((input) => {
                document.getElementById(input + '_tr').classList.remove('hidden');
            });
            toggle_log_cue();
        } else if (["Audiobooks", "Comedy"].includes(cat)) {
            ['artist', 'bitrates', 'cataloguenumber', 'formats', 'logcue', 'media',
                'oclc', 'recordlabel', 'releasetypes'
            ].forEach((input) => {
                document.getElementById(input + '_tr').classList.add('hidden');
            });
            document.getElementById('year_tr').classList.remove('hidden');
        } else {
            ['artist', 'bitrates', 'cataloguenumber', 'formats', 'logcue', 'media',
                'oclc', 'recordlabel', 'releasetypes', 'year'
            ].forEach((input) => {
                document.getElementById(input + '_tr').classList.add('hidden');
            });
        }
    }

    function add_tag() {
        let tags     = document.getElementById('tags');
        const name   = tags.value;
        const chosen = document.getElementById('genre_tags').selectedOptions[0].value;
        if (name == '') {
            tags.value = chosen;
        } else if (chosen != '---') {
            tags.value = tags.value + ', ' + chosen;
        }
    }

    function toggle_group(group) {
        const all_check  = document.getElementById('toggle_' + group).checked;
        const group_name = (group === 'cat') ? 'filter_cat[]' : (group + '[]');
        Array.from(document.getElementsByName(group_name)).forEach((cb) => {
            cb.checked = all_check;
        });
        if (["formats", "media"].includes(group)) {
            toggle_log_cue();
        }
    }

    function toggle_log_cue() {
        let logcue_tr = document.getElementById('logcue_tr');
        if (!logcue_tr) {
            return;
        }
        if (
            document.getElementsByName('formats[]')[1].checked // FLAC
            &&
            document.getElementsByName('media[]')[0].checked   // CD
        ) {
            logcue_tr.classList.remove('hidden');
        } else {
            logcue_tr.classList.add('hidden');
        }
        toggle_log_score();
    }

    function toggle_log_score() {
        if (document.getElementById('needlog').checked) {
            document.getElementById('logscore').classList.remove('hidden');
        } else {
            document.getElementById('logscore').classList.add('hidden');
        }
    }

    function recheck_all(group) {
        let all_checked = true;
        const name = (group === 'cat') ? 'filter_cat[]' : (group + '[]');
        Array.from(document.getElementsByName(name)).forEach((e) => {
            if (!e.checked) {
                all_checked = false;
            }
        });
        document.getElementById('toggle_' + group).checked = all_checked;
    }

    function init_input() {
        document.getElementById('artist-add').addEventListener('click', (e) => {
            artist_add();
            e.preventDefault();
        });
        document.getElementById('artist-remove').addEventListener('click', (e) => {
            artist_remove();
            e.preventDefault();
        });
        document.getElementById('artist_0').addEventListener('blur', () => {
            check_various_artists();
        });

        document.getElementById('categories').addEventListener('change', () => {
            init_category_form();
        });
        document.getElementById('genre_tags').addEventListener('change', () => {
            add_tag();
        });
        document.getElementById('needlog').addEventListener('click', () => {
            toggle_log_score();
        });
        const minLogScore = document.getElementById('minlogscore');
        if (minLogScore) {
            minLogScore.addEventListener('change', () => {
                document.getElementById('needlogscore').innerHTML = minLogScore.value;
            });
        }
        init_checkbox_all();
        init_category_form();
        toggle_log_cue();
    }

    function init_checkbox_all() {
        Array.from(document.getElementsByName('bitrates[]')).forEach((encoding) => {
            encoding.addEventListener('change', () => {
                document.getElementById('toggle_bitrates').checked = false;
                recheck_all('bitrates');
            });
        });
        Array.from(document.getElementsByName('formats[]')).forEach((format) => {
            format.addEventListener('change', () => {
                document.getElementById('toggle_formats').checked = false;
                recheck_all('formats');
                toggle_log_cue();
            });
        });
        Array.from(document.getElementsByName('media[]')).forEach((media) => {
            media.addEventListener('change', () => {
                document.getElementById('toggle_media').checked = false;
                toggle_log_cue();
                recheck_all('media');
            });
        });
        document.getElementById('toggle_formats').addEventListener('change', () => {
            toggle_group('formats');
        });
        document.getElementById('toggle_bitrates').addEventListener('change', () => {
            toggle_group('bitrates');
        });
        document.getElementById('toggle_media').addEventListener('change', () => {
            toggle_group('media');
        });
    }

    function init_vote() {
        document.getElementById('amount_box').addEventListener('input', () => {
            recalculate_bounty();
        });
        document.getElementById('unit').addEventListener('input', () => {
            recalculate_bounty();
        });
        document.getElementById('button').addEventListener('click', (e) => {
            const requestId = document.getElementById('requestid');
            if (requestId != null) {
                add_bounty(
                    DETAIL_PAGE,
                    parseInt(requestId.value),
                    parseFloat(document.getElementById('amount').value),
                    parseInt(document.getElementById('votecount').textContent),
                    parseInt(document.getElementById('current_uploaded').value),
                    parseInt(document.getElementById('current_downloaded').value),
                    parseFloat(document.getElementById('current_rr').value),
                );
                // disable to require a reload before voting again
                e.target.classList.add("hidden");
                document.getElementById('vote-help').innerHTML =
                    "Reload the page if you wish to vote again";
                recalculate_bounty();
            }
        });

        recalculate_bounty();
    }

    function init_request_page(action) {
        if (['edit', 'new'].includes(action)) {
            init_input();
        }
        if (['view', 'new'].includes(action)) {
            init_vote();
        }
    }

    function init_index_page() {
        init_checkbox_all();
        document.getElementById('toggle_cat').addEventListener('change', () => {
            toggle_group('cat');
        });
        document.getElementById('toggle_releases').addEventListener('change', () => {
            toggle_group('releases');
        });
        Array.from(document.getElementsByName('filter_cat[]')).forEach((cat) => {
            cat.addEventListener('change', () => {
                document.getElementById('toggle_cat').checked = false;
                recheck_all('cat');
            });
        });
        Array.from(document.getElementsByName('releases[]')).forEach((release) => {
            release.addEventListener('change', () => {
                document.getElementById('toggle_releases').checked = false;
                recheck_all('releases');
            });
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        const page = window.location.href.match(/\brequests\.php.*?action=(edit|new|view)/);
        if (page) {
            init_request_page(page[1]);
        } else if (window.location.pathname == '/requests.php') {
            init_index_page();
        }
        Array.from(document.querySelectorAll('.request-vote')).forEach((span) => {
            span.addEventListener('click', (e) => {
                add_bounty(
                    VOTE_PAGE,
                    parseInt(e.target.dataset.id),
                    parseFloat(e.target.dataset.bounty),
                    parseInt(e.target.dataset.n),
                    parseInt(document.getElementById('current_uploaded').value),
                    parseInt(document.getElementById('current_downloaded').value),
                    parseFloat(document.getElementById('current_rr').value),
                );
            });
        });
    });
}());


//# sourceMappingURL=browse.js.map