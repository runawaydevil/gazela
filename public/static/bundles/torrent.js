/* Bundle: torrent */
/* Generated: 2025-10-09T20:07:33.881Z */
/* Environment: development */

/* File: torrent.js */
/* global ajax, byte_format, error_message, save_message */

let MainArtistCount = 0;
let StartBox;

function ChangeCategory(catid) {
    if (catid == 1) {
        $('#split_releasetype').gshow();
        $('#split_artist').gshow();
        $('#split_year').gshow();
    } else if (catid == 4 || catid == 6) {
        $('#split_releasetype').ghide();
        $('#split_year').gshow();
        $('#split_artist').ghide();
    } else {
        $('#split_releasetype').ghide();
        $('#split_artist').ghide();
        $('#split_year').ghide();
    }
}

function ArtistManager() {
    let GroupID = window.location.search.match(/[?&]id=(\d+)/);
    if (typeof GroupID == 'undefined') {
        return;
    } else {
        GroupID = GroupID[1];
    }
    const ArtistList = document.getElementById('artist_list');
    const ArtistManager = document.getElementById('artistmanager');
    if (!ArtistList) {
        return false;
    } else if (ArtistManager) {
        ArtistManager.classList.toggle('hidden');
        ArtistList.classList.toggle('hidden');
    } else {
        MainArtistCount = 0;
        const elArtistManager = document.createElement('div');
        elArtistManager.id = 'artistmanager';

        const elArtistList = ArtistList.cloneNode(true);
        elArtistList.id = 'artistmanager_list';
        const artists = elArtistList.getElementsByClassName('artist_entry');
        for (let i = 0; i < artists.length; i++) {
            let importance;
            switch (artists[i].classList[0]) {
                case 'artists_main':
                    importance = 1;
                    break;
                case 'artists_guest':
                    importance = 2;
                    break;
                case 'artists_remix':
                    importance = 3;
                    break;
                case 'artists_composers':
                    importance = 4;
                    break;
                case 'artists_conductors':
                    importance = 5;
                    break;
                case 'artists_dj':
                    importance = 6;
                    break;
                case 'artists_producer':
                    importance = 7;
                    break;
                case 'artists_arranger':
                    importance = 8;
                    break;
                default:
                    continue;
            }
            const AliasID = artists[i].dataset.aliasid;
            const elBox = document.createElement('input');
            elBox.type = 'checkbox';
            elBox.id = 'artistmanager_box' + i;
            elBox.name = 'artistmanager_box';
            elBox.value = importance + ';' + AliasID;
            elBox.onclick = function(e) { SelectArtist(e,this); };
            artists[i].insertBefore(elBox, artists[i].firstChild);
            if (importance === 1 || importance === 4 || importance === 6) {
                MainArtistCount++;
            }
        }
        elArtistManager.appendChild(elArtistList);

        let elArtistForm = document.createElement('form');
        elArtistForm.id = 'artistmanager_form';
        elArtistForm.method = 'post';

        let elGroupID = document.createElement('input');
        elGroupID.type = 'hidden';
        elGroupID.name = 'groupid';
        elGroupID.value = GroupID;
        elArtistForm.appendChild(elGroupID);

        let elAction = document.createElement('input');
        elAction.type = 'hidden';
        elAction.name = 'manager_action';
        elAction.id = 'manager_action';
        elAction.value = 'manage';
        elArtistForm.appendChild(elAction);

        elAction = document.createElement('input');
        elAction.type = 'hidden';
        elAction.name = 'action';
        elAction.value = 'manage_artists';
        elArtistForm.appendChild(elAction);

        let elAuth = document.createElement('input');
        elAuth.type = 'hidden';
        elAuth.name = 'auth';
        elAuth.value = document.body.dataset.auth;
        elArtistForm.appendChild(elAuth);

        let elSelection = document.createElement('input');
        elSelection.type = 'hidden';
        elSelection.id = 'artists_selection';
        elSelection.name = 'artists';
        elArtistForm.appendChild(elSelection);

        let elSubmitDiv = document.createElement('div');
        let elRole = document.createElement('select');
        elRole.name = 'importance';
        elRole.id = 'artists_importance';

        let elOpt = document.createElement('option');
        elOpt.value = 1;
        elOpt.innerHTML = 'Main artist';
        elRole.appendChild(elOpt);
        elOpt = document.createElement('option');
        elOpt.value = 2;
        elOpt.innerHTML = 'Guest artist';
        elRole.appendChild(elOpt);
        elOpt = document.createElement('option');
        elOpt.value = 4;
        elOpt.innerHTML = 'Composer';
        elRole.appendChild(elOpt);
        elOpt = document.createElement('option');
        elOpt.value = 5;
        elOpt.innerHTML = 'Conductor';
        elRole.appendChild(elOpt);
        elOpt = document.createElement('option');
        elOpt.value = 6;
        elOpt.innerHTML = 'DJ / Compiler';
        elRole.appendChild(elOpt);
        elOpt = document.createElement('option');
        elOpt.value = 3;
        elOpt.innerHTML = 'Remixer';
        elRole.appendChild(elOpt);
        elOpt = document.createElement('option');
        elOpt.value = 7;
        elOpt.innerHTML = 'Producer';
        elRole.appendChild(elOpt);
        elOpt = document.createElement('option');
        elOpt.value = 8;
        elOpt.innerHTML = 'Arranger';
        elRole.appendChild(elOpt);
        elSubmitDiv.appendChild(elRole);
        elSubmitDiv.appendChild(document.createTextNode(' '));

        elSubmitDiv.className = 'body';
        let elSubmit = document.createElement('input');
        elSubmit.type = 'button';
        elSubmit.value = 'Update';
        elSubmit.onclick = ArtistManagerSubmit;
        elSubmitDiv.appendChild(elSubmit);
        elSubmitDiv.appendChild(document.createTextNode(' '));

        let elDelButton = document.createElement('input');
        elDelButton.type = 'button';
        elDelButton.value = 'Delete';
        elDelButton.onclick = ArtistManagerDelete;
        elSubmitDiv.appendChild(elDelButton);

        elArtistForm.appendChild(elSubmitDiv);
        elArtistManager.appendChild(elArtistForm);
        ArtistList.parentNode.appendChild(elArtistManager);
        $('#artist_list').ghide();
    }
}

function SelectArtist(e,obj) {
    if (window.event) {
        e = window.event;
    }
    const EndBox = Number(obj.id.substr(17));
    if (!e.shiftKey || typeof StartBox == 'undefined') {
        StartBox = EndBox;
    }
    const Dir = (EndBox > StartBox ? 1 : -1);
    const checked = obj.checked;
    for (let i = StartBox; i !== EndBox; i += Dir) {
        const el = document.getElementById('artistmanager_box' + i);
        if (el) {
            el.checked = checked;
        }
    }
    StartBox = EndBox;
}

function ArtistManagerSubmit() {
    let Selection = new Array();
    let MainSelectionCount = 0;
    for (let i = 0, boxes = $('[name="artistmanager_box"]'); boxes.raw(i); i++) {
        if (boxes.raw(i).checked) {
            Selection.push(boxes.raw(i).value);
            if (boxes.raw(i).value.substr(0,1) == '1') {
                MainSelectionCount++;
            }
        }
    }
    if (Selection.length == 0 || ($('#manager_action').raw().value == 'delete' && !confirm('Are you sure you want to delete '+Selection.length+' artists from this group?'))) {
        return;
    }
    $('#artists_selection').raw().value = Selection.join(',');
    if ((($('#artists_importance').raw().value != 1 && $('#artists_importance').raw().value != 4 && $('#artists_importance').raw().value != 6) || $('#manager_action').raw().value == 'delete') && MainSelectionCount == MainArtistCount) {
        if (!$('.error_message').raw()) {
            error_message('All groups need to have at least one main artist, composer, or DJ.');
        }
        $('.error_message').raw().scrollIntoView();
        return;
    }
    $('#artistmanager_form').raw().submit();
}

function ArtistManagerDelete() {
    $('#manager_action').raw().value = 'delete';
    ArtistManagerSubmit();
    $('#manager_action').raw().value = 'manage';
}

function Vote(amount, requestid) {
    if (typeof amount == 'undefined') {
        amount = parseInt($('#amount').raw().value);
    }
    if (amount == 0) {
         amount = 20 * 1024 * 1024;
    }

    let votecount;
    if (!requestid) {
        requestid = $('#requestid').raw().value;
        votecount = $('#votecount').raw();
    } else {
        votecount = $('#vote_count_' + requestid).raw();
    }

    ajax.get('requests.php?action=takevote&id=' + requestid + '&auth=' + document.body.dataset.auth + '&amount=' + amount, function (response) {
            if (response == 'bankrupt') {
                error_message("You do not have sufficient upload credit to add " + byte_format(amount) + " to this request");
                return;
            } else if (response == 'missing') {
                error_message("Cannot find this request");
                return;
            } else if (response == 'filled') {
                error_message("This request has already been filled");
                return;
            } else if (response == 'success') {
                votecount.innerHTML = (parseInt(votecount.innerHTML)) + 1;
            } else {
                error_message("Error on saving request vote. Please try again later.");
                return;
            }

            if ($('#total_bounty').results() > 0) {
                let totalBounty = parseInt($('#total_bounty').raw().value);
                totalBounty += (amount * (1 - $('#request_tax').raw().value));
                $('#total_bounty').raw().value = totalBounty;
                $('#formatted_bounty').raw().innerHTML = byte_format(totalBounty);

                save_message("Your vote of " + byte_format(amount) + ", adding a " + byte_format(amount * (1 - $('#request_tax').raw().value)) + " bounty, has been added");
                $('#button').raw().disabled = true;
            } else {
                save_message("Your vote of " + byte_format(amount) + " has been added");
            }
        }
    );
}


/* File: upload.js */
/* global showWarningMessage */

let AllowedMediaFormat = {
    WEB:        ['FLAC', 'MP3', 'AAC'],
    CD:         ['FLAC', 'MP3', 'AAC'],
    SACD:       ['FLAC', 'MP3', 'AAC'],
    DVD:        ['FLAC', 'MP3', 'AC3', 'DTS'],
    BD:         ['FLAC', 'MP3', 'AC3', 'DTS'],
    DAT:        ['FLAC', 'MP3', 'AAC'],
    Vinyl:      ['FLAC', 'MP3', 'AAC'],
    Soundboard: ['FLAC', 'MP3', 'AAC'],
    Cassette:   ['FLAC', 'MP3', 'AAC'],
};

let AllowedAudiobookFormat = ['FLAC', 'MP3', 'AAC'];

let AllowedBitrate = {
    FLAC: {
        list: ['24bit Lossless', 'Lossless'],
        rank: [1, 0],
    },
    MP3: {
        list: ['320', 'V0 (VBR)', 'V1 (VBR)', 'V2 (VBR)', '256', '192', '160', '128', '96', '64', 'Other'],
        rank: [0, 1],
    },
    AAC: { list: ['256'], rank: [0] },
    AC3: { list: ['Other'], rank: [0] },
    DTS: { list: ['Other'], rank: [0] },
};

let MAX_EXTRA_FORMATS = 5;
let MAX_RIPLOGS = 400;

let ArtistCount      = 0;
let ArtistJsonCount  = 0;
let ExtraFormatCount = 0;

// the form starts with one logfile field
let LogCount         = 1;

function MBhide() {
    document.getElementById("musicbrainz_popup").style.display = "none";
    document.getElementById("popup_background").style.display = "none";
}
function MBshow() {
    document.getElementById("musicbrainz_popup").style.display = "block";
    document.getElementById("popup_background").style.display = "block";
}

function Categories() {
    let dynamic_form = $('#dynamic_form');
    $.when(
        $.ajax({url: 'ajax.php?action=upload_section&categoryid=' + $('#categories').raw().value, dataType: 'text'}),
        $.ajax({url: 'ajax.php?action=upload_section&js=1&categoryid=' + $('#categories').raw().value, dataType: 'text'})
    ).then(
        function (resp1, resp2) {
            if (resp1[1] !== 'success' || resp2[1] !== 'success') {
                console.error('Error fetching upload form');
                return;
            }
            dynamic_form.raw().innerHTML = resp1[0];
            uploadFormInit();
            let script = document.createElement('script', {'type': 'text/javascript'});
            script.innerHTML = resp2[0];
            document.body.append(script);
            dynamic_form.data('loaded', true);
        },
        function (err) {
            console.error(err);
        },
    );
}

function Remaster() {
    if ($('#remaster').raw().checked) {
        $('#remaster_true').gshow();
    } else {
        $('#remaster_true').ghide();
    }
}

function changeMedia() {
    CheckYear();
    setAllowedFormat('#format', '#bitrate');
}

function setAllowedFormat(formatField, bitrateField) {
    let media = $('#media').val();
    let fmt = $(formatField).val();
    $(formatField).empty().append(new Option('---', ''));
    if (document.getElementById('form-music-upload')) {
        if (media === '---') {
            $(bitrateField).empty().append(new Option('---', ''));
            $('#upload_logs').ghide();
            $('#other_bitrate_span').ghide();
            $('#format_warning').raw().innerHTML = '';
            return;
        }
        $.each(AllowedMediaFormat[media], function(k) {
            $(formatField).append(new Option(AllowedMediaFormat[media][k], AllowedMediaFormat[media][k]));
        });
    } else if (document.getElementById('form-audiobook-upload')) {
        $.each(AllowedAudiobookFormat, function(k) {
            $(formatField).append(new Option(AllowedAudiobookFormat[k], AllowedAudiobookFormat[k]));
        });
    }
    if (fmt === '---' || (media !== undefined && AllowedMediaFormat[media].indexOf(fmt) == -1)) {
        fmt = 'FLAC';
    }
    if (fmt === "---" || (media !== undefined && (['DVD', 'BD'].indexOf(media) == -1 && ['AC3', 'DTS'].indexOf(fmt) > -1))) {
        fmt = 'FLAC';
        $('#bitrate').val(AllowedBitrate['FLAC'].list[AllowedBitrate['FLAC'].rank[0]]);
    }
    $(formatField).val(fmt);
    if ($('#upload_logs').length) {
        if (formatField === '#format' && fmt === 'FLAC' && media === 'CD') {
            $('#upload_logs').gshow();
        }
        else {
            $('#upload_logs').ghide();
        }
        $('#format_warning').raw().innerHTML = ($(formatField).val() === 'AAC')
            ? 'AAC torrents may only be uploaded if they represent editions unavailable on Orpheus in any other format sourced from the same medium and edition <a href="rules.php?p=upload#r2.1.21" target="_blank">(2.1.21)</a>'
            : '';
    }
    setAllowedBitrate(formatField, bitrateField);
}

function setAllowedBitrate(formatField, bitrateField) {
    let media = $('#media').val();
    let fmt = $(formatField).val();
    let btr = $(bitrateField).val();
    $(bitrateField).empty().append(new Option('---', ''));
    if (media === '---' || fmt === '---') {
        $('#other_bitrate_span').ghide();
        return;
    }
    let allowed = AllowedBitrate[fmt];
    $.each(allowed.list, function(k) {
        if (!(media == 'CD' && allowed.list[k] == '24bit Lossless')) {
            $(bitrateField).append(new Option(allowed.list[k], allowed.list[k]));
        }
    });
    if (btr === '' || allowed.list.indexOf(btr) == -1) {
        btr = allowed.list[allowed.rank[0]];
    }
    $(bitrateField).val(btr);
    if (btr !== 'Other') {
        $('#other_bitrate_span').ghide();
    } else {
        $('#other_bitrate_span').gshow();
    }
}

function AltBitrate() {
    if ($('#other_bitrate').raw().value >= 320) {
        $('#vbr').raw().disabled = true;
        $('#vbr').raw().checked = false;
    } else {
        $('#vbr').raw().disabled = false;
    }
}

function addFormatRow() {
    if (ExtraFormatCount == MAX_EXTRA_FORMATS) {
        return;
    }
    if (++ExtraFormatCount == MAX_EXTRA_FORMATS) {
        $("#add_format").css('visibility', 'hidden');
    }

    const formatFieldNum = ExtraFormatCount;
    $("#remove_format").show();

    let master = $(document.createElement("tr"))
        .attr({
            id: 'extra_format_row_' + formatFieldNum
        })
        .insertBefore('#extra_format_placeholder');

    $(document.createElement("td"))
        .addClass('label')
        .html("Extra format " + formatFieldNum + ":")
        .appendTo(master);
    let row = $(document.createElement("td"))
        .appendTo(master);
    $(document.createElement("input"))
        .attr({
            id: "extra_file_" + formatFieldNum,
            type: 'file',
            name: "extra_file_" + formatFieldNum,
            size: 30,
            accept: "application/x-bittorrent,.torrent",
        })
        .appendTo(row);
    $(document.createElement("span"))
        .html("&nbsp;&nbsp;&nbsp;&nbsp;Format: ")
        .appendTo(row);

    let formatSelect = $(document.createElement("select"))
        .attr({
            id: "format_" + formatFieldNum,
            name: 'extra_format[]'
        })
        .change(function () {
            setAllowedBitrate('#format_' + formatFieldNum, '#bitrate_' + formatFieldNum);
        });
    let used = getUsedPairs();
    $.each(AllowedBitrate, function(k,v) {
        if (!(k in used) || used[k].length < AllowedBitrate[k].list.length) {
            formatSelect.append(new Option(k, k));
        }
    });
    formatSelect.val('MP3').appendTo(row);

    // bitrates
    $(document.createElement("span")).html("&nbsp;&nbsp;&nbsp;&nbsp;Bitrate: ").appendTo(row);
    let bitrateSelect = $(document.createElement("select"))
        .attr({
            id:"bitrate_" + formatFieldNum,
            name:'extra_bitrate[]'
        })
        .append(new Option('---', ''));
    $.each(AllowedBitrate.MP3.list, function(k, v) {
        if (!(v == 'Other' || (used.MP3 && used.MP3.indexOf(v) !== -1))) {
            bitrateSelect.append(new Option(v, v));
        }
    });
    let nf;
    if (!used.MP3 || used.MP3.indexOf('320') == -1) { nf = 0; }
    else if (used.MP3.indexOf('V0 (VBR)') == -1) { nf = 1; }
    else if (used.MP3.indexOf('V2 (VBR)') == -1) { nf = 2; }
    if (nf !== undefined) {
        bitrateSelect.val(AllowedBitrate.MP3.list[
            AllowedBitrate.MP3.rank[nf]
        ]);
    }
    bitrateSelect.change(function () {
        setAllowedBitrate('#format_' + formatFieldNum, '#bitrate_' + formatFieldNum);
    }).appendTo(row);

    // release description
    let desc_row = $(document.createElement("tr"))
        .attr({ id: "desc_row"})
        .css('cursor', 'pointer')
        .appendTo(row);
    $(document.createElement("a"))
        .html("&nbsp;&nbsp;[Add Release Description]")
        .css('marginLeft', '-5px')
        .click(function () {
            $("#extra_release_desc_" + formatFieldNum)
                .toggle(300);
        })
        .appendTo(desc_row) ;
    $(document.createElement("textarea"))
        .attr({
            id: "extra_release_desc_" + formatFieldNum,
            name: "extra_release_desc[]",
            cols: 60,
            rows: 4,
            style: 'display:none; margin-left: 5px; margin-top: 10px; margin-bottom: 10px;'
        })
        .appendTo(desc_row);
    $("#post").val("Upload torrents");
}

function removeFormatRow() {
    if (ExtraFormatCount == 0) {
        return;
    }
    if (ExtraFormatCount-- > 0) {
        $("#extra_format_placeholder").prev().remove();
        if (ExtraFormatCount == 0) {
            $("#remove_format").hide();
        }
        $("#add_format").css('visibility', 'visible');
        $("#post").val("Upload torrents");
    }
}

function getUsedPairs() {
    // fetch the format/bitrate combinations already used in the form
    let fmt = $('#format').val();
    let btr = $('#bitrate').val();
    let used = {};
    if (fmt !== '' && btr !== '' && AllowedBitrate[fmt].list.indexOf(btr) != -1) {
        used[fmt] = [btr];
    }
    for (let e = 1; e < ExtraFormatCount; e++) {
        fmt = $("#format_" + e).val();
        btr = $("#bitrate_" + e).val();
        if (fmt !== '' && btr !== '' && AllowedBitrate[fmt].list.indexOf(btr) != -1) {
            if (fmt in used) {
                used[fmt].push(btr);
            }
            else {
                used[fmt] = [btr];
            }
        }
    }
    return used;
}

function add_tag() {
    if ($('#tags').raw().value == "") {
        $('#tags').raw().value = $('#genre_tags').raw().options[$('#genre_tags').raw().selectedIndex].value;
    } else if (!($('#genre_tags').raw().options[$('#genre_tags').raw().selectedIndex].value === '---')) {
        $('#tags').raw().value = $('#tags').raw().value + ', ' + $('#genre_tags').raw().options[$('#genre_tags').raw().selectedIndex].value;
    }
}

function AddLogField(acceptTypes) {
    if (LogCount > MAX_RIPLOGS) {
        return;
    }
    LogCount++;
    let LogField = document.createElement("input");
    LogField.type = "file";
    LogField.id = "logfile_" + LogCount;
    LogField.name = "logfiles[]";
    LogField.accept = acceptTypes;
    LogField.multiple = true;
    LogField.size = 50;
    let x = $('#logfields').raw();
    x.appendChild(document.createElement("br"));
    x.appendChild(LogField);
}

function AddExtraLogField(id) {
    if (LogCount > MAX_RIPLOGS) {
        return;
    }
    let LogField = document.createElement("input");
    LogField.type = "file";
    LogField.id = "file_" + id;
    LogField.name = "logfile_" + id + "[]";
    LogField.size = 50;
    let x = $('#logfields_' + id).raw();
    x.appendChild(document.createElement("br"));
    x.appendChild(LogField);
    LogCount++;
}

function RemoveLogField() {
    if (LogCount === 1) {
        return;
    }
    let x = $('#logfields').raw();
    for (let i = 0; i < 2; i++) {
        x.removeChild(x.lastChild);
    }
    LogCount--;
}

function AddArtistField() {
    if (ArtistCount >= 200) {
        return;
    }
    ArtistCount++;
    let ArtistField = document.createElement("input");
    ArtistField.type = "text";
    ArtistField.id = "artist_" + ArtistCount;
    ArtistField.name = "artists[]";
    ArtistField.size = 45;
    ArtistField.onblur = CheckVA;

    let RoleField = document.createElement("select");
    RoleField.id = "importance_" + ArtistCount;
    RoleField.name = "importance[]";
    RoleField.options[0] = new Option("Main", "1");
    RoleField.options[1] = new Option("Guest", "2");
    RoleField.options[2] = new Option("Composer", "4");
    RoleField.options[3] = new Option("Conductor", "5");
    RoleField.options[4] = new Option("DJ / Compiler", "6");
    RoleField.options[5] = new Option("Remixer", "3");
    RoleField.options[6] = new Option("Producer", "7");
    RoleField.options[7] = new Option("Arranger", "8");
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
    RoleField.selectedIndex = mapping[$("#importance_" + (ArtistCount - 1)).val()];

    let x = $('#artistfields').raw();
    x.appendChild(document.createElement("br"));
    x.appendChild(ArtistField);
    x.append(' ');
    x.appendChild(RoleField);

    if ($("#artist_0").data("gazelle-autocomplete")) {
        $(ArtistField).live('focus', function() {
            $(ArtistField).autocomplete({
                serviceUrl : 'artist.php?action=autocomplete'
            });
        });
    }
}

function RemoveArtistField() {
    if (ArtistCount === 0) {
        return;
    }
    let x = $('#artistfields').raw();
    for (let i = 0; i < 3; i++) {
        x.removeChild(x.lastChild);
    }
    ArtistCount--;
}


function CheckVA () {
    let shown = false;
    for (let i = 0; i < ArtistCount; i++) {
        let artistId = "#artist_" + i;
        if ($(artistId).raw().value.toLowerCase().trim().match(/^(va|various(\sa|a)rtis(t|ts)|various)$/)) {
            $('#vawarning').gshow();
            shown = true;
            break;
        }
    }
    if (!shown) {
        $('#vawarning').ghide();
    }
}

function CheckYear() {
    let media = $('#media').raw().options[$('#media').raw().selectedIndex].text;
    let mediaOld = (media == "---" || media == "Vinyl" || media == "Soundboard" || media == "Cassette");
    let year = $('#year').val();
    let unknown = $('#unknown').prop('checked');
    if (year < 1982 && year != '' && !mediaOld && !unknown) {
        $('#yearwarning').gshow();
        $('#remaster').raw().checked = true;
        $('#remaster_true').gshow();
    } else if (unknown) {
        $('#remaster').raw().checked = true;
        $('#yearwarning').ghide();
        $('#remaster_true').gshow();
    } else {
        $('#yearwarning').ghide();
    }
}

function ToggleUnknown() {
    if ($('#unknown').raw().checked) {
        $('#remaster_year').raw().value = "";
        $('#remaster_title').raw().value = "";
        $('#remaster_record_label').raw().value = "";
        $('#remaster_catalogue_number').raw().value = "";

        if ($('#groupremasters').raw()) {
            $('#groupremasters').raw().selectedIndex = 0;
            $('#groupremasters').raw().disabled = true;
        }

        $('#remaster_year').raw().disabled = true;
        $('#remaster_title').raw().disabled = true;
        $('#remaster_record_label').raw().disabled = true;
        $('#remaster_catalogue_number').raw().disabled = true;
    } else {
        $('#remaster_year').raw().disabled = false;
        $('#remaster_title').raw().disabled = false;
        $('#remaster_record_label').raw().disabled = false;
        $('#remaster_catalogue_number').raw().disabled = false;

        if ($('#groupremasters').raw()) {
            $('#groupremasters').raw().disabled = false;
        }
    }
}

function GroupRemaster() {
    let remasters = JSON.parse($('#json_remasters').raw().value);
    let index = $('#groupremasters').raw().options[$('#groupremasters').raw().selectedIndex].value;
    if (index != "") {
        $('#remaster_year').raw().value = remasters[index][1];
        $('#remaster_title').raw().value = remasters[index][2];
        $('#remaster_record_label').raw().value = remasters[index][3];
        $('#remaster_catalogue_number').raw().value = remasters[index][4];
    }
}

function loadThumbnail() {
    let url = $('#image').val();
    if (url === '') {
        $('#thumbnail').attr('src', '').hide();
    } else {
        $('#thumbnail').attr('src', url).show();
    }
}

/**
 * Accepts a mapping which is an object where each prop is the id of
 * an html element and the value corresponds to a key in the data object
 * which we want to put as the value of the html element.
 *
 * @param mapping
 * @param data
 */
function jsonFill(source, mapping) {
    for (let prop in mapping) {
        // skip releasetype, it is a special case
        if (prop === 'releasetype' || !Object.prototype.hasOwnProperty.call(mapping, prop)) {
            continue;
        }
        if (source[mapping[prop]] && source[mapping[prop]] !== '') {
            $('#' + prop).val(source[mapping[prop]]).trigger('change');
        }
    }
}

function fillEncodingField(encoding) {
    if ($("#bitrate option[value='" + encoding + "']").length > 0) {
        $('#bitrate').val(encoding);
    }
    else {
        $('#bitrate').val('Other').trigger('change');
        setTimeout(function() {
            if (encoding.length > 5 && encoding.substr(-5) === '(VBR)') {
                encoding = encoding.substr(0, encoding.length - 6);
                $('#vbr').prop('checked', true);
            }
            $('#other_bitrate').val(encoding);
        }, 50);
    }
}

function fillArtist(artistlist, role) {
    for (let i = 0; i < artistlist.length; i++) {
        if (artistlist[i]['name']) {
            if (ArtistJsonCount++ > 0) {
                AddArtistField();
            }
            $('#artist_' + ArtistCount).val(artistlist[i]['name']);
            $('#importance_' + ArtistCount).val(role);
        }
    }
}

function fillMusicForm(group, torrent, source) {
    if (group['musicInfo']) {
        // JSON property to HTML value for artist role
        let mapping = {
            artists: 1,
            with: 2,
            composers: 4,
            conductor: 5,
            dj: 6,
            remixedBy: 3,
            producer: 7,
            arranger: 8,
        };
        for (let prop in group['musicInfo']) {
            if (Object.prototype.hasOwnProperty.call(group['musicInfo'], prop)) {
                fillArtist(group['musicInfo'][prop], mapping[prop]);
            }
        }
    }

    // fill out group info
    jsonFill(group, {
        record_label: 'recordLabel',
        catalogue_number: 'catalogueNumber',
        album_desc: 'wikiBBcode',
    });

    // ideally, the torrent json contains a releaseName field that is human readable,
    // and through which we can correspond it to our site's dropdown. Otherwise,
    // we assume they are using the original WCD category IDs, which is augmented
    // for specific well-known sources.
    let releaseTypeName = group['releaseTypeName'] || group['releaseName'];
    if (!releaseTypeName) {
        const releaseTypes = {
            1: 'Album',
            3: 'Soundtrack',
            5: 'EP',
            6: 'Anthology',
            7: 'Compilation',
            9: 'Single',
            11: 'Live album',
            13: 'Remix',
            14: 'Bootleg',
            15: 'Interview',
            16: 'Mixtape',
            21: 'Unknown',
        };
        if (source === 'red') {
            Object.assign(releaseTypes, {
                17: 'Demo',
                18: 'Concert Recording',
                19: 'DJ Mix',
            });
        }

        releaseTypeName = releaseTypes[group['releaseType']];
    }

    if (releaseTypeName) {
        $("#releasetype option")
            .filter(function() { return $(this).text().toLowerCase() === releaseTypeName.toLowerCase(); })
            .prop('selected', true)
            .trigger('change');
    } else {
        $("#releasetype").val($("#releasetype option:first").val());
    }


    // fill out torrent info
    jsonFill(torrent, {
        media: 'media',
    });

    setAllowedFormat('#format', '#bitrate');

    jsonFill(torrent, {
        format: 'format',
    });

    setAllowedBitrate('#format', '#bitrate');

    jsonFill(torrent, {
        bitrate: 'bitrate',
    });

    // deal with potential "string" bools
    if (torrent['scene'] && torrent['scene'] !== 'false') {
        $('#scene').prop('checked', torrent['scene']);
    }

    if (torrent['remastered'] && torrent['remastered'] !== 'false') {
        $('#remaster').prop('checked', true).triggerHandler('click');
        jsonFill(torrent, {
            remaster_year: 'remasterYear',
            remaster_title: 'remasterTitle',
            remaster_record_label: 'remasterRecordLabel',
            remaster_catalogue_number: 'remasterCatalogueNumber',
        });
    }
}

function fillForm(group, torrent, source) {
    jsonFill(group, {
        title: 'name',
        year: 'year',
        image: 'wikiImage',
    });

    if (!group['categoryName'] || group['categoryName'] === 'Music') {
        fillMusicForm(group, torrent, source);
    }
    else if (group['categoryName'] === 'Comedy') {
        jsonFill(torrent, {
            format: 'format',
        });
    }

    // other columns
    fillEncodingField(torrent['encoding']);
    if (group['tags']) {
        $('#tags').val(Object.values(group['tags']).filter(f => f != "").join(', '));
    }
    if (torrent['description']) {
        // This does not get converted to HTML in the ajax endpoint
        $('#release_desc').val(torrent['description']);
    }

    // reset the file input
    let el = $('#torrent-json-file');
    el.wrap('<form>').closest('form').get(0).reset();
    el.unwrap();
}

function WaitForCategory(callback) {
    setTimeout(function() {
        let dynamic_form = $('#dynamic_form');
        if (dynamic_form.data('loaded') === true) {
            dynamic_form.data('loaded', false);
            callback();
        }
        else {
            setTimeout(function(){WaitForCategory(callback);}, 400);
        }
    }, 100);
}

function insertParsedJson(data, source) {
    const group = data['response']['group'];
    let torrent = data['response']['torrent'];
    if (Array.isArray(torrent)) {
        torrent = torrent[0];
    }

    const categories_mapping = {
        'Music': 0,
        'Applications': 1,
        'E-Books': 2,
        'Audiobooks': 3,
        'E-Learning Videos': 4,
        'Comedy': 5,
        'Comics': 6
    };

    const categories = $('#categories');
    if (!group['categoryName']) {
        group['categoryName'] = 'Music';
    }
    categories.val(categories_mapping[group['categoryName']]).triggerHandler('change');

    function completeFill() {
        // delay for the form to change before filling it
        WaitForCategory(function() {
            fillForm(group, torrent, source);
        });
    }

    // ideally we are getting the JSON file from an endpoint that does not make use reverse
    // HTML back into BBCode. We use `wikiBBcode` here, RED uses `bbBody`.
    if (group['wikiBBcode'] === undefined) {
        if (group['bbBody'] !== undefined) {
            group['wikiBBcode'] = group['bbBody'];
            completeFill();
        } else if (group['wikiBody']) {
            // worst case, we only have some rendered html code, ask the server to convert it back to bbcode
            $.post('upload.php?action=parse_html',
                {'html': group['wikiBody']}
            ).done((response) => {
                group['wikiBBcode'] = response.responseText;
            }).fail((xhr) => {
                alert("Error parsing the torrent group description.");
                console.error(xhr);
                group['wikiBBcode'] = '';
            }).always(() => {
                completeFill();
            });
        } else {
            group['wikiBBcode'] = '';
            completeFill();
        }
    } else {
        completeFill();
    }
}

function ParseUploadJson() {
    const reader = new FileReader();
    let source;
    reader.addEventListener('load', function() {
        try {
            let data = JSON.parse(reader.result.toString());
            data = unescapeStrings(data); // deal with legacy JS files that have html entities
            insertParsedJson(data, source);
        }
        catch (e) {
            alert("Failed to parse JSON file.");
            console.error(e);
        }
    }, false);

    const file = $('#torrent-json-file')[0].files[0];
    if (file) {
        if (file.name.endsWith('[redacted.ch].json')) {
            source = 'red';
        }
        reader.readAsText(file);
    }
}

function createUploadWarningElement(warnings) {
    const text = "Your torrent was successfully uploaded. However, " +
        "there were some problems:";
    const el = document.createElement('div');
    el.classList.add('upload-warnings');
    const textbox = document.createElement('span');
    textbox.innerText = text;
    const warnList = document.createElement('ul');
    for (const warning of warnings) {
        const li = document.createElement('li');
        li.innerHTML = warning;
        warnList.appendChild(li);
    }
    el.append(textbox, warnList);
    return el;
}

/**
 * Recursively iterate over the whole parsed JSON object and remove all html escapes
 * in strings (excluding object keys).
 */
function unescapeStrings(json_obj) {
    if (!json_obj) {
        return json_obj;
    } else if (Array.isArray(json_obj)) {
        json_obj.forEach((e, i) => {
            json_obj[i] = unescapeStrings(e);
        });
    } else if (typeof json_obj === 'object') {
        for (const [key, value] of Object.entries(json_obj)) {
            // wikiBody is supposed to be html, wikiBBcode was generated by our gazelle fork
            // and should not contain html entities (unless the uploader made an error)
            if (key !== 'wikiBody' && key !== 'wikiBBcode') {
                json_obj[key] = unescapeStrings(value);
            }
        }
    } else if (typeof json_obj === 'string') {
        return htmlDecode(json_obj);
    }
    return json_obj;
}

/**
 * convert html entities to utf-8 characters
 */
function htmlDecode(string) {
    const doc = new DOMParser().parseFromString(string, 'text/html');
    return doc.documentElement.textContent;
}

function checkFields() {
    let error = 0;
    // When your DOM is historically fucked up...
    let is_new = $("#torrent-new").val() == "1";
    let is_music = (typeof($('#categories').val()) != "undefined" && $('#categories').val() == "0");
    let is_edit = (typeof($('#edittype').val()) != "undefined" && $('#edittype').val() == "1");
    $("#check").empty();
    if (!is_edit && (is_new && !$('#file').val())) {
        ++error;
        $("#check").append('<li>No torrent file specified, no-one will be able to download from you.</li>');
    }
    if (!is_edit && (is_new && !$('#title').val())) {
        ++error;
        $("#check").append('<li>No title specified.</li>');
    }
    if ($('#tags').val() == '') {
        ++error;
        $("#check").append('<li>You must add at least one tag that describes this release.</li>');
    }
    if (is_music) {
        if (is_new && !$('#artist_0').val()) {
            ++error;
            $("#check").append('<li>No artist specified. There must be at least Main artist.</li>');
        }
        if ($('#year').val() == '') {
            ++error;
            $("#check").append('<li>No year specified. When was this released?</li>');
        }
        if (is_new && $('#releasetype').val() == '---') {
            ++error;
            $("#check").append('<li>Release type (Album, EP, ...) not specified.</li>');
        }
        if (is_new && $('#media').val() == '---') {
            ++error;
            $("#check").append('<li>Media type (CD, WEB, ...) not specified.</li>');
        }
        if (is_new && $('#format').val() == '---') {
            ++error;
            $("#check").append('<li>Format (FLAC, MP3, ...) not specified.</li>');
        }
        if ($('#bitrate').val() == '---') {
            ++error;
            $("#check").append('<li>Bitrate (Lossless, 320, V0 (VBR), ...) not specified.</li>');
        }
        if (LogCount > 1 && !$('#upload_logs')[0].classList.contains('hidden')) {
            let missing = 0;
            for (let i = 1; i <= LogCount; i++) {
                if (!$('#logfile_' + i).val()) {
                    ++missing;
                }
            }
            if (missing) {
                ++error;
                $("#check").append('<li>You specified that there was a logfile for this rip but did not add it (Expected: '
                    + LogCount + ', missing: ' + missing + ').</li>');
            }
        }
        if ($('#album_desc').val() == '') {
            ++error;
            $("#check").append('<li>You need to add a description to this release (which also improves its chance of being snatched).</li>');
        }
    }
    if (error) {
        if (is_music) {
            $("#check").append('<li>Using <b>YADG</b> solves many such problems automatically, check it out in the forums.</li>');
        }
        $("#check").append('<li><strong class="important_text">You must correct the above problems.</strong></li>');
        $("#check").show();
    } else {
        $("#check").hide();
    }

    return error == 0;
}

function musicFormInit() {
    $('#torrent-json-file').change(function () {
        ParseUploadJson();
    });
    $('#musicbrainz_button').click(function () {
        MBshow();
    });
    $('#popup_close').click(function () {
        MBhide();
    });
    $('#media').change(function () {
        changeMedia();
    });
    $('#format').change(function () {
        setAllowedFormat('#format', '#bitrate');
    });
    $('#bitrate').change(function () {
        setAllowedBitrate('#format', '#bitrate');
    });
    $('#add_format').click(function () {
        addFormatRow();
    });
    $('#remove_format').click(function () {
        removeFormatRow();
    });
    $('#other_bitrate_span').click(function () {
        AltBitrate();
    });
    $('#image').change(function () {
        loadThumbnail();
    });
    ArtistCount      = 0;
    ArtistJsonCount  = 0;
    ExtraFormatCount = 0;

    // the form starts with one logfile field
    LogCount         = 1;
}

function audiobookFormInit() {
    $('#format').change(function () {
        setAllowedFormat('#format', '#bitrate');
    });
    $('#bitrate').change(function () {
        setAllowedBitrate('#format', '#bitrate');
    });
}

function uploadFormInit(firstInit = false) {
    if (document.getElementById('form-music-upload')) {
        musicFormInit();
    } else if (document.getElementById('form-audiobook-upload')) {
        audiobookFormInit();
    }

    if (firstInit) {
        // create a handler to submit upload form data to ajax.php?action=upload
        // will display errors or redirect to the uploaded torrent, or filled request, on success
        document.getElementById('upload_table').addEventListener('submit', (ev) => {
            if (!checkFields()) {
                ev.preventDefault();
                return;
            }
            const target = ev.target;
            const submit_btn = document.getElementById('post');
            submit_btn.disabled = true;
            if (target.classList.contains('edit_form')) {
                // edit form, not upload
                return;
            }
            ev.preventDefault();

            const uploadForm = new FormData(target);
            const request = new XMLHttpRequest();

            request.addEventListener('loadend', (ev) => {
                const response = ev.target.response;
                if (!response || response['status'] !== "success") {  // error
                    const errorElem = document.getElementById('check');
                    const li = document.createElement("li");
                    if (response && response['error']) {
                        li.innerHTML = response['error'];
                    } else {
                        console.log("server response", ev.target);
                        li.innerText = "There was an error uploading your torrent. Please try again.";
                    }
                    errorElem.replaceChildren(li);
                    errorElem.style.display = 'inherit';
                    submit_btn.disabled = false;
                } else {  // success
                    const resp = response['response'];
                    let url;
                    if (resp['fillRequest']) {
                        url = 'requests.php?action=view&id=' + resp['fillRequest']['requestId'];
                    } else {
                        const gid = resp['groupId'];
                        const tid = resp['torrentId'];
                        url = `torrents.php?id=${gid}&torrentid=${tid}#torrent${tid}`;
                    }
                    if (resp['warnings']?.length) {  // show warning popup
                        const callback = () => {
                            window.location.href = url;
                        };
                        showWarningMessage(createUploadWarningElement(resp['warnings']), callback);
                    } else {  // no problems, redirect to newly uploaded torrent or filled request
                        window.location.href = url;
                    }
                }
            });

            request.open('POST', 'ajax.php?action=upload');
            request.responseType = 'json';
            request.send(uploadForm);
        });
    }
}

document.addEventListener('DOMContentLoaded', function () {
    uploadFormInit(true);
});


/* File: validate_upload.js */
(function () {
    document.addEventListener('DOMContentLoaded', function () {
        // Upload button is clicked
        $("#post").click(function(e) {
            // Make sure "Music" category is selected.
            if ($("#categories").find(":selected").val() == 0) {
                checkHasMainArtist(e);
            }
        });

        /**
         * Make sure a main artist is selected.
         */
        function checkHasMainArtist(e) {
            var has_main = false;
            $("select[id^=importance]").each(function() {
                if ($(this).find(":selected").val() == 1) {
                    has_main = true;
                }
            });
            if (!has_main) {
                alert('A "Main" artist is required');
                // Don't POST the form.
                e.preventDefault();
            }
        }
    });
})();


/* File: cover_art.js */
(function () {
    var show_all = false;
    var current;
    document.addEventListener('DOMContentLoaded', function() {
        show_all = $(".show_all_covers").text() == "Show one";
        $(".next_cover").click(function(e) {
            e.preventDefault();
            var next = $(this).data("gazelle-next-cover");
            $("#cover_controls_" + (next - 1)).hide();
            $("#cover_controls_" + next).show();
            $("#cover_div_" + (next - 1)).hide();
            $("#cover_div_" + next).show();
            if ($("#cover_" + next).attr("src").length == 0) {
                $("#cover_" + next).attr("src", $("#cover_" + next).data("gazelle-temp-src"));
            }

        });
        $(".prev_cover").click(function(e) {
            e.preventDefault();
            var prev = $(this).data("gazelle-prev-cover");
            $("#cover_controls_" + (prev + 1)).hide();
            $("#cover_controls_" + prev).show();
            $("#cover_div_" + (prev + 1)).hide();
            $("#cover_div_" + prev).show();
        });

        $(".show_all_covers").click(function(e) {
            e.preventDefault();
            if (!show_all) {
                current = $("#covers div:visible").attr("id");
                show_all = true;
                $(this).text("Show one");
                $("#covers img").each(function() {
                    $(this).attr("src", $(this).data("gazelle-temp-src"));
                });
                $("#covers div").each(function() {
                    $(this).show();
                    $(this).after("<span class=\"cover_seperator\"><br /><hr /><br /></span>");
                    $(".next_cover").hide();
                    $(".prev_cover").hide();
                });
                $(".cover_seperator:last").remove();
            } else {
                show_all = false;
                $(this).text("Show all");
                $("#covers div").each(function() {
                    if ($(this).attr("class") != "head") {
                        if ($(this).attr("id") != current) {
                            $(this).hide();
                        }
                        $(".next_cover").show();
                        $(".prev_cover").show();
                    }
                });
                $(".cover_seperator").remove();
            }

        });
    });
})();


/* File: release_sort.js */
/* global sortable_list_default */

document.addEventListener('DOMContentLoaded', function() {
    let serialize = function () {
        let a = [];
        $('#sortable input').each(function () {
            a.push(this.id);
        });
        $('#sorthide').val(JSON.stringify(a));
    };

    serialize();

    // Couldn't use an associative array because JavaScript sorting is stupid
    // https://dev-answers.blogspot.com/2012/03/javascript-object-keys-being-sorted-in.html
    $('#sortable')
        .on('click', 'input', function () {
            // the + converts the boolean to either 1 or 0
            this.id = this.id.slice(0, -1) + +this.checked;
            serialize();
        })
        .sortable({
            placeholder: 'ui-state-highlight',
            update: serialize
        });

    $('#toggle_sortable').click(function (e) {
        e.preventDefault();
        $('#sortable_container').slideToggle(function () {
            $('#toggle_sortable').text($(this).is(':visible') ? 'Collapse' : 'Expand');
        });
    });

    $('#reset_sortable').click(function (e) {
        e.preventDefault();
        $('#sortable').html(sortable_list_default); // var sortable_list_default is found on edit.php
        serialize();
    });
});


//# sourceMappingURL=torrent.js.map