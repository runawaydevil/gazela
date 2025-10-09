/* Bundle: user */
/* Generated: 2025-10-09T20:07:33.904Z */
/* Environment: development */

/* File: user.js */
"use strict";

function init_invitetree_toggle(toggle) {
    let invitetree = document.getElementById('invitetree');
    toggle.addEventListener('click', async (e) => {
        e.preventDefault();
        if (!invitetree.classList.contains('hidden')) {
            invitetree.classList.add('hidden');
            toggle.innerHTML = 'View';
        } else if (invitetree.innerHTML.trim() !== "") {
            invitetree.classList.remove('hidden');
            toggle.innerHTML = 'Hide';
        } else {
            invitetree.innerHTML = "Loading...";
            invitetree.classList.remove('hidden');
            let form = new FormData();
            form.append('id', toggle.dataset.id);
            form.append('auth', document.body.dataset.auth);
            const response = await fetch(
                '?action=load-invitetree', {
                    'method': "POST",
                    'body': form,
                },
            );
            invitetree.innerHTML = await response.json();
            toggle.innerHTML = 'Hide';
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    function toggle_audit_trail() {
        let button = document.getElementById('admincommentbutton');
        let view   = document.getElementById('staffnotes');
        if (view.classList.contains('hidden')) {
            button.innerHTML = 'Hide';
            view.classList.remove('hidden');
        } else {
            button.innerHTML = 'View';
            view.classList.add('hidden');
        }
    }

    document.getElementById('admincommentbutton')?.addEventListener('click', (e) => {
        toggle_audit_trail();
        e.preventDefault();
    });

    let passkey = document.getElementById('passkey');
    passkey.addEventListener('click', (e) => {
        passkey.innerHTML = (passkey.innerHTML == 'View')
            ? passkey.dataset.key
            : 'View';
        e.preventDefault();
    });

    document.getElementById('gen-password').addEventListener('click', () => {
        document.getElementById('change_password').value = Array(32)
            .fill('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz')
            .map((str) => { return str[Math.floor(Math.random() * str.length)]; })
            .join('');
    });

    function download_warning() {
        return confirm('If you no longer have the content, your ratio WILL be affected; be sure to check the cumulative size of all torrents before redownloading!');
    }

    document.getElementById('collect-upload')?.addEventListener('click', () => { return download_warning(); });
    document.getElementById('collect-snatch')?.addEventListener('click', () => { return download_warning(); });
    document.getElementById('collect-seeding')?.addEventListener('click', () => { return download_warning(); });

    let adjuster = document.getElementById('warning-adjust');
    if (adjuster) {
        adjuster.addEventListener('click', () => {
            if (adjuster.options[adjuster.selectedIndex].value == '---') {
                document.getElementById('ReduceWarningTR').classList.remove('hidden');
                document.getElementsByName('ReduceWarning')[0].disabled = false;
            } else {
                document.getElementById('ReduceWarningTR').classList.add('hidden');
                document.getElementsByName('ReduceWarning')[0].disabled = true;
            }
        });
    }

    let invitetree_toggle = document.querySelector('.user-invite-tree');
    if (invitetree_toggle) {
        init_invitetree_toggle(invitetree_toggle);
     }
});


/* File: user-hover.js */
"use strict";

document.addEventListener('DOMContentLoaded', () => {
    function bgcolor(id, color) {
        document.querySelectorAll('[data-id="' + id + '"]').forEach(function(user) {
            user.style.backgroundColor = color;
        });
    }

    const user = document.querySelectorAll('.user-hover');
    user.forEach((u) => {
        u.addEventListener('mouseenter', (e) => {
            bgcolor(e.target.dataset.id, "#008000");
        });
        u.addEventListener('mouseleave', (e) => {
            bgcolor(e.target.dataset.id, "");
        });
    });
});


/* File: user_settings.js */
const PARANOIA_STATS   = 3;
const userFormSelector = '#userform table.user_options';
const searchSelector   = userFormSelector + ' > tbody > tr';

function uncheck_if_disabled(checkbox) {
    if (checkbox.disabled) {
        checkbox.checked = false;
    }
}

function refresh_paranoia() {
    // Required Ratio is almost deducible from downloaded, the count of seeding and the count of snatched
    // we will "warn" the user by automatically checking the required ratio box when they are
    // revealing that information elsewhere
    if (!document.querySelector('input[name=p_ratio]')) {
        return;
    }

    [ 'requestsfilled', 'requestsvoted'].forEach((val) => {
        document.querySelector('input[name=p_list_' + val + ']').disabled
            = !(
                document.querySelector('input[name=p_count_' + val + ']').checked
                && document.querySelector('input[name=p_bounty_' + val + ']').checked
            );
    });

    [
        'collagecontribs', 'collages', 'leeching', 'torrentcomments',
        'perfectflacs', 'seeding', 'snatched', 'uniquegroups', 'uploads',
    ].forEach((val) => {
        document.querySelector('input[name=p_l_' + val + ']').disabled
            = !document.querySelector('input[name=p_c_' + val + ']').checked;
        uncheck_if_disabled(document.querySelector('input[name=p_l_' + val + ']'));
    });

    if (document.querySelector('input[name=p_c_seeding]').checked
        && document.querySelector('input[name=p_c_snatched]').checked
        && (
            document.querySelector('input[name=p_downloaded]').checked
            ||
            (document.querySelector('input[name=p_uploaded]').checked
                && document.querySelector('input[name=p_ratio]').checked
            )
        )
    ) {
        document.querySelector('input[type=checkbox][name=p_requiredratio]').checked = true;
    } else {
        document.querySelector('input[type=checkbox][name=p_requiredratio]').disabled = false;
    }

    // unique groups, "Perfect" FLACs and artists added are deducible from the list of uploads
    if (document.querySelector('input[name=p_l_uploads]').checked) {
        [
            'input[name=p_c_perfectflacs]', 'input[name=p_l_perfectflacs]',
            'input[name=p_c_uniquegroups]', 'input[name=p_l_uniquegroups]',
            'input[type=checkbox][name=p_artistsadded]',
        ].forEach((val) => {
            document.querySelector(val).checked = true;
            document.querySelector(val).disabled = true;
        });
    } else {
        document.querySelector('input[name=p_c_uniquegroups]').disabled = false;
        document.querySelector('input[name=p_c_perfectflacs]').disabled = false;
        document.querySelector('input[type=checkbox][name=p_artistsadded]').disabled = false;
    }

    if (!document.querySelector('input[name=p_l_collagecontribs]').checked) {
        document.querySelector('input[name=p_l_collages]').checked = false;
    }
    uncheck_if_disabled(document.querySelector('input[name=p_l_collages]'));
}

function paranoia_configure(setting) {
    Array.from(document.querySelectorAll('input[type="checkbox"]'))
        .filter((cb) => { return cb.name.match(/^p_(?!lastseen)/)})
        .forEach((cb) => {
            cb.checked = (setting == PARANOIA_STATS) ? !cb.name.match(/^p_l(?:ist)?_/) : setting;
        });
    refresh_paranoia();
}

function paranoia_stats() {
    paranoia_configure(PARANOIA_STATS);
    document.querySelector('input[name=p_l_collages]').checked = false;
}

function paranoia_all() {
    paranoia_configure(false);
    document.querySelector('input[name=p_c_collages]').checked = false;
    document.querySelector('input[name=p_l_collages]').checked = false;
}

function paranoia_none() {
    paranoia_configure(true);
}

function toggle_identicons() {
    const disable_avatars = document.getElementById('disableavatars').value;
    const identicons_elem = document.getElementById('identicons');
    if (['2', '3'].includes(disable_avatars)) {
        identicons_elem.classList.remove('hidden');
    } else {
        identicons_elem.classList.add('hidden');
    }
}

function init_css_gallery() {
    let gallery = Array.from(
        document.querySelectorAll('input[name="stylesheet_gallery"]')
    );

    let stylesheet = document.querySelector('select#stylesheet');
    function update_radio() {
        let radio = gallery[
            gallery.findIndex((g) => { return g.value == stylesheet.value; })
        ];
        radio.click();
        radio.parentNode.parentNode.classList.add('selected');
    }

    stylesheet.addEventListener('change', () => {
        // select the appropriate gallery item, clear the external url
        update_radio();
        external_url.value = '';
    });

    // If no custom stylesheet, select the current gallery
    let external_url = document.querySelector('input#styleurl');
    if (external_url.value === '') {
        update_radio();
    }
    external_url.addEventListener('keydown', () => {
        // If the custom CSS field is changed, clear radio buttons
        gallery.forEach((g) => {
            g.checked = false;
        });
    });
    external_url.addEventListener('keyup', (e) => {
        // If the field is empty, select appropriate gallery item again by the drop-down
        if (e.target.value === "") {
            update_radio();
        }
    });

    // When a gallery radio is clicked, update the drop-down
    gallery.forEach((g) => {
        g.addEventListener('change', () => {
            stylesheet.value = g.value;
            external_url.value = '';
        });
    });

    // gallery visibility can be toggled
    let toggle = document.getElementById('toggle_css_gallery');
    toggle.addEventListener('click', (e) => {
        if (toggle.innerHTML === 'Hide gallery') {
            toggle.innerHTML = 'Show gallery';
            document.getElementById('css_gallery').style.display = 'none';
        } else {
            toggle.innerHTML = 'Hide gallery';
            document.getElementById('css_gallery').style.display = 'block';
        }
        e.preventDefault();
    });
}

document.addEventListener('DOMContentLoaded', () => {
    Array.from(document.querySelectorAll("#settings_sections li"))
        .filter((li) => { return li.dataset.gazelleSectionId != 'live_search'; })
        .forEach((li) => {
            li.addEventListener('click', (e) => {
                const id = li.dataset.gazelleSectionId;
                if (id === 'all_settings') {
                    document.querySelectorAll(userFormSelector).forEach((s) => {
                        s.style.display = '';
                    });
                } else {
                    document.querySelectorAll(userFormSelector).forEach((s) => {
                        s.style.display = 'none';
                    });
                    document.getElementById(id).style.display = '';
                }
                e.preventDefault();
            });
        });

    function fuzzyMatch(str, pattern) {
        if (!str.length || !pattern.length) {
            return true;
        }
        pattern = pattern.split("").reduce((a,b) => { return a + ".*" + b; });
        return new RegExp(pattern).test(str);
    }

    let s = document.getElementById('settings_search');
    s.addEventListener('keyup', () => {
        const search = s.value.toLowerCase().trim();
        if (search.length == 0) {
            document.querySelector(searchSelector).style.display = '';
        } else {
            Array.from(document.querySelectorAll(searchSelector))
                .filter((div) => { return !div.classList.contains('colhead_dark'); })
                .forEach((e) => {
                    const text = e.querySelector('td').textContent.trim().toLowerCase();
                    e.style.display = (fuzzyMatch(text, search)) ? '' : 'none';
                });
        }
    });

    const pop = document.getElementsByClassName("notification-popup");
    const trad = document.getElementsByClassName("notification-trad");
    for (let e of pop) {
        e.addEventListener('click', () => {
            document.getElementById(e.id.replace("popup","traditional")).checked = false;
        });
    }

    for (let e of trad) {
        e.addEventListener('click', () => {
            document.getElementById(e.id.replace("traditional","popup")).checked = false;
        });
    };

    document.getElementById('gen-irc-key').addEventListener('click', () => {
        document.getElementById('irckey').value = Array(32)
            .fill('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz')
            .map((str) => { return str[Math.floor(Math.random() * str.length)]; })
            .join('');
    });

    document.getElementById('paranoid-none').addEventListener('click', () => { paranoia_none(); });
    document.getElementById('paranoid-stats').addEventListener('click', () => { paranoia_stats(); });
    document.getElementById('paranoid-all').addEventListener('click', () => { paranoia_all(); });

    Array.from(document.getElementsByClassName('paranoia-setting')).forEach((e) => {
        e.addEventListener("change", () => {
            refresh_paranoia();
        });
    });

    document.getElementById('save-profile').addEventListener('click', (e) => {
        if (document.getElementById('resetpasskey').checked) {
            if (!confirm('Are you sure you want to reset your passkey?')) {
                e.preventDefault();
            }
        }
    });

    refresh_paranoia();
    toggle_identicons();
    document.getElementById('disableavatars').addEventListener('change', () => { toggle_identicons(); });
    init_css_gallery();

    const sendTestPush = document.getElementById("send-test-push");
    sendTestPush.addEventListener("click", async () => {
        await fetch("ajax.php?action=push_test", {method: "POST"});
    });

    document.getElementById("cycle-push-topic").addEventListener("click", async () => {
        if (sendTestPush.hidden || confirm("This will invalidate your previous push notification topic. Continue?")) {
            const response = await fetch("ajax.php?action=push_cycle_topic", {method: "POST"});
            const responseJson = await response.json();
            document.getElementById("push-topic").innerHTML = responseJson.response;
            sendTestPush.hidden = false;
        }
    });
});


/* File: user_notifications.js */
/* global gazURL, noty */

document.addEventListener('DOMContentLoaded', function() {
    var skip = getSkippedPage();
    $('.noty-notification').each(function() {
        var $this = $(this);
        var type = $this.data('noty-type'),
            importance = $this.data('noty-importance'),
            id = $this.data('noty-id'),
            url = $this.data('noty-url');
        if (type != skip) {
            createNoty(type, id, $this.text(), url, importance);
        }
        $this.remove();
    });
});

function getSkippedPage() {
    var skip, url = new gazURL();
    switch(url.path) {
        case "inbox":
            if (url.query.length == 0 || (url.query.length == 1 && Object.prototype.hasOwnProperty.call(url.query, 'sort'))) {
                skip = "Inbox";
            }
            break;
        case "userhistory":
            if (url.query['action'] == "subscriptions") {
                skip = "Subscriptions";
            }
            if (url.query['action'] == "quote_notifications") {
                skip = "Quotes";
            }
            if (url.query['action'] == "subscribed_collages") {
                skip = "Collages";
            }
            break;
        case "user":
            if (url.query['action'] == "notify") {
                skip = "Torrents";
            }
            break;
        case "blog":
            if (url.query.length == 0) {
                skip = "Blog";
            }
            break;
        case "index":
            if (url.query.length == 0) {
                skip = "News";
            }
            break;
        case "staffpm":
            if (url.query.length == 0) {
                skip = "StaffPM";
            }
            break;
        default:
            break;
    }
    return skip;
}

function createNoty(type, id, message, url, importance) {
    var hideButtons = !url;
    noty({
        text: message,
        type: importance,
        layout: 'bottomRight',
        closeWith: ['click'],
        animation: {
            open: {height: 'toggle'},
            close: {height: 'toggle'},
            easing: 'swing',
            speed: 250
        },
        buttonElement : 'a',
        buttons: [
        {
            addClass: 'brackets noty_button_view' + (hideButtons ? ' hidden' : ''), text: 'View', href: url
        },
        {
            addClass: 'brackets noty_button_clear', text: 'Clear', onClick: function($noty) {
                $noty.close();
                clear(type, id);
            }
        },
        {
            addClass: 'brackets noty_button_close ', text: 'Hide', onClick: function($noty) {
                $noty.close();
            }
        },
        ]
    });
}

function clear(type, id) {
    $.ajax({
        type : "POST",
        url: "ajax.php?action=clear_user_notification",
        dataType: "json",
        data : {
            "type" : type,
            "id" : id
        }
    });
}


/* File: preview_paranoia.js */
(function() {
    // Used to get user ID from URL.
    function getURLParameter(name) {
        return decodeURIComponent((new RegExp('[?|&]' + name + '=' + '([^&;]+?)(&|#|;|$)').exec(location.search)||[null,""])[1].replace(/\+/g, '%20'))||null;
    }
    // Attach click event on document ready.
    $(function(){
        $('a#preview_paranoia').click(function(event) {
            event.preventDefault();
            var paranoia = {};
            // Build an object of unchecked (hidden, not allowed for others to see) paranoias.
            // We "abuse" object keys to implement sets in JavaScript. This is simpler and
            // more memory efficient than building a string and working through that each time.
            $('input[name^="p_"]').each(function() {
                if (!$(this).prop('checked')) {
                    var attribute = $(this).attr('name').replace(/^p_/,'');
                    if (/_c$/.test(attribute)) {
                        paranoia[attribute.replace(/_.$/,'') + '+'] = 1;
                    } else if (/_l$/.test(attribute)) {
                        if (typeof paranoia[attribute.replace(/_.$/,'') + '+'] == "undefined") {
                            paranoia[attribute.replace(/_.$/,'')] = 1;
                        }
                    } else {
                        paranoia[attribute] = 1;
                    }
                }
            });
            // Build into a comma-delimited string.
            var paranoiaString = "";
            for (var key in paranoia) {
                if (key === 'length' || !paranoia.hasOwnProperty(key)) {
                    continue;
                }
                paranoiaString += key+',';
            }
            // Get rid of trailing comma.
            paranoiaString = paranoiaString.substring(0, paranoiaString.length - 1);
            // Get user ID from URL parameter.
            var userId = getURLParameter("id");
            // Open a new tab with specified paranoia settings.
            window.open('user.php?id=' + encodeURIComponent(userId) + '&preview=1&paranoia=' + encodeURIComponent(paranoiaString), '_blank');
        });
    });
})();


//# sourceMappingURL=user.js.map