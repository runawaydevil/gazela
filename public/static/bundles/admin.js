/* Bundle: admin */
/* Generated: 2025-10-09T20:07:33.870Z */
/* Environment: development */

/* File: admin.js */
"use strict";

function init_pitch(sel) {
    const input = document.getElementById('pitch');
    sel.addEventListener('change', () => {
        input.value = (sel.value === '0')
            ? ''
            : sel.options[sel.selectedIndex].text;
    });
}

function init_user_audit(button) {
    button.addEventListener('click', (e) => {
        const view = document.getElementById('historical-view');
        if (view.classList.contains('hidden')) {
            button.innerHTML = 'Hide';
            view.classList.remove('hidden');
        } else {
            button.innerHTML = 'View';
            view.classList.add('hidden');
        }
        e.preventDefault();
    });
}

document.addEventListener('DOMContentLoaded', () => {
    const selector = document.getElementById('news-pitch');
    if (selector) {
        init_pitch(selector);
    }
    const historical = document.getElementById('historical-notes');
    if (historical) {
        init_user_audit(historical);
    }
});


/* File: user_perm.js */
document.addEventListener('DOMContentLoaded', function() {
    $("#perm-defaults").click(function() {
        for (let i = 0; i < $('#permissionsform').raw().elements.length; i++) {
            let element = $('#permissionsform').raw().elements[i];
            if (element.id.substr(0, 8) == 'default_') {
                $('#' + element.id.substr(8)).raw().checked = element.checked;
            }
        }
        return false;
    });
});


/* File: reports.js */
/* global ajax */

function toggleNotes(id) {
    var style = $('#notes_div_' + id).raw().style.display;
    if (style == "none") {
        $('#notes_div_' + id).raw().style.display = "block";
    }
    else {
        $('#notes_div_' + id).raw().style.display = "none";
    }
}

function saveNotes(id) {
    var notes = $('#notes_' + id).raw().value;
    notes = notes.replace(/(\r\n|\n\r|\r|\n)/g, '<br />');
    var post = new Array();
    post['id'] = id;
    post['notes'] = notes;
    ajax.post('reports.php?action=add_notes', post, function (response) {
        if (JSON.parse(response)['status'] != 'success') {
            alert("Error, could not save notes");
        }
    });

}

function claim(id) {
    var post = new Array();
    post['id'] = id;
    ajax.post('reports.php?action=claim', post, function (response) {
        var json = JSON.parse(response);
        if (json['status'] == 'failure') {
            alert("Error, could not claim.");
        }
        if (json['status'] == 'dupe') {
            alert("Oops, this report has already been claimed.");
        }
        if (json['status'] == 'success') {
            var username = json['username'];
            $('#claim_' + id).raw().innerHTML = '<a href="#" onclick="return false;">Claimed by ' + username + '</a>';
        }
    });
}

function unClaim(id) {
    const post = {
        id: id,
        remove: 1,
    };
    ajax.post('reports.php?action=unclaim', post, function (response) {
        var json = JSON.parse(response);
        if (json['status'] == 'success') {
            document.getElementById('claimed_' + id).innerHTML = '<a href="#" id="claim_' + id + '" onclick="claim(' + id + '); return false;" class="brackets">Claim</a>';
        }
    });
}

function resolve(id, claimer) {
    let answer = true;
    if (!claimer) {
        if (document.getElementById('claimed_' + id)) {
            answer = confirm("This is a claimed report. Are you sure you want to resolve it?");
        }
    }
    if (answer) {
        ajax.post('reports.php?action=resolve', 'report_form_' + id, function (response) {
                var json = JSON.parse(response);
                if (json['status'] == 'success') {
                    $('#report_' + id).remove();
                } else {
                    alert(json['status']);
                }
            }
        );
    }
    return false;
}

document.addEventListener('DOMContentLoaded', () => {
    let reports = document.querySelectorAll(".user-report-reason");
    reports.forEach((report) => {  
        report.addEventListener("click", () => {
            report.classList.toggle("user-report-reason");
        }, false);
    });
});


/* File: reportsv2.js */
"use strict";

function ChangeReportType() {
    $.post("reportsv2.php?action=ajax_report", $('#reportform').serialize(), function(response) {
        $('#dynamic_form').html(response);
    });
}

function ChangeResolve(reportid) {
    const url = 'reportsv2.php?action=ajax_get_resolve_options&type='
        + document.getElementById('resolve_type' + reportid).value;
    $.getJSON(url, function(x) {
        $('#delete' + reportid).prop('checked', x[0]);
        if ($('#uploaderid' + reportid).val() === $('#reporterid' + reportid).val()) {
            $('#upload' + reportid).prop('checked', false);
            $('#warning' + reportid).val('0');
        } else {
            $('#upload' + reportid).prop('checked', x[1]);
            $('#warning' + reportid).val(x[2]);
        }
        $('#update_resolve' + reportid).enable();
    });
}

function Load(reportid) {
    document.getElementById('resolve_type' + reportid).value = document.getElementById('type' + reportid).value;
    ChangeResolve(reportid);
}

function ErrorBox(reportid, message) {
    $('#all_reports').prepend('<div class="box pad center" id="error_box">Message from report ' + reportid + ': ' + message + '\n<input type="button" value="Hide Errors" onclick="HideErrors();" /></div>');
}

function HideErrors() {
    document.getElementById('error_box')?.remove();
}

function TakeResolve(reportid) {
    $('#submit_' + reportid).disable();
    $.post("reportsv2.php?action=takeresolve", $('#reportform_' + reportid).serialize(), function(response) {
        if (response) {
            ErrorBox(reportid, response);
        } else {
            if ($('#from_delete' + reportid).length) {
                window.location.search = '?id=' + $('#from_delete' + reportid).val();
            } else {
                $('#report' + reportid).remove();
                if ($('#dynamic').prop('checked')) {
                    NewReport(1);
                }
            }
        }
    });
}

function NewReport(q, view, id) {
    let url = 'reportsv2.php?action=ajax_new_report&uniqurl=' + q;
    if (view) {
        url += '&view=' + view;
    }
    if (id) {
        url += '&id=' + id;
    }
    $.get(url, function (response) {
        if (response) {
            const div = $(response);
            const id = div.data("reportid");
            if (!$('#report'+id).length) {
                $('#all_reports').append(div);
                $('#no_reports').remove();
                if ($('#type', div).length) {
                    Load(id);
                }
            }
        } else {
            // No new reports at this time
            if (!$('.report').length && !$('#no_reports') == 0) {
                $('#all_reports').append($('<div id="no_reports" class="box pad center"><strong>No new reports! \\o/</strong></div>'));
                return;
            }
        }
        if (--q > 0) {
            // Recursion to avoid grabbing the same report multiple times
            NewReport(q, view, id);
        }
    });
}

function AddMore(view, id) {
    // Function will add the amount of reports in the input box unless that will take it over 50
    const num = parseInt($('#repop_amount').val()) || 10;
    const curCount = $('.report').length;
    if (curCount < 50) {
        NewReport(Math.min(num, 50 - curCount), view, id);
    }
}

function SendPM(reportid) {
    $.post('reportsv2.php?action=ajax_take_pm', $('#reportform_' + reportid).serialize(), function(response) {
        $('#uploader_pm' + reportid).val(response);
    });
}

function UpdateComment(reportid) {
    $.post('reportsv2.php?action=ajax_update_comment', $('#reportform_' + reportid).serialize(), function(response) {
        if (response) {
            alert(response);
        }
    });
}

function GiveBack(reportid) {
    if (reportid) {
        $.get("reportsv2.php?action=ajax_unclaim&id=" + reportid, function(response) {
            if (response) {
                alert(response);
            }
        });
        $('#report' + reportid).remove();
    } else {
        $('#all_reports input[name="reportid"]').each(function() {
            $.get("reportsv2.php?action=ajax_unclaim&id=" + this.value, function(response) {
                if (response) {
                    alert(response);
                }
            });
            $('#report' + this.value).remove();
        });
    }
}

function ManualResolve(reportid) {
    $('#resolve_type' + reportid).append('<option value="manual">Manual Resolve</option>').val('manual');
    TakeResolve(reportid);
}

function Dismiss(reportid) {
    $('#resolve_type' + reportid).append('<option value="dismiss">Invalid Report</option>').val('dismiss');
    TakeResolve(reportid);
}

function Grab(reportid) {
    if (reportid) {
        $.get("reportsv2.php?action=ajax_claim&id=" + reportid, function(response) {
            if (response == 1) {
                $('#grab' + reportid).disable();
            } else {
                alert('Grab failed for some reason :/');
            }
        });
    } else {
        $('#all_reports input[name="reportid"]').each(function() {
            const reportid = this.value;
            $.get("reportsv2.php?action=ajax_claim&id=" + reportid, function(response) {
                if (response == 1) {
                    $('#grab' + reportid).disable();
                } else {
                    alert("One of those grabs failed, sorry I can't be more useful :P");
                }
            });
        });
    }
}

function MultiResolve() {
    $('input[name="multi"]:checked').each(function() {
        TakeResolve(this.id.substr(5));
    });
}

function UpdateResolve(reportid) {
    const url = 'reportsv2.php?action=ajax_update_resolve&reportid=' + reportid
        + "&auth=" + $('input[name="auth"]').val()
        + "&newresolve=" + $('#resolve_type' + reportid).val()
        + "&categoryid=" + $('#categoryid' + reportid).val();
    $.get(url, function(response) {
        $('#update_resolve' + reportid).disable();
    });
}


function Switch(reportid, otherid) {
    // We want to switch positions of the reported torrent
    // This entails invalidating the current report and creating a new with the correct preset.
    Dismiss(reportid);

    const report = {
        auth: document.body.dataset.auth,
        reportid: reportid,
        otherid: otherid,
    };

    $.post('reportsv2.php?action=ajax_switch', report, function(response) {
        //Returns new report ID.
        if (isNaN(response)) {
            alert(response);
        } else {
            window.location = 'reportsv2.php?view=report&id=' + response;
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    let reportType = document.getElementById('type');
    if (reportType) {
        reportType.addEventListener('change', () => {
            ChangeReportType();
        });
        ChangeReportType();
    }

    Array.from(document.getElementsByClassName('report-clear')).forEach((clear) => {
        clear.addEventListener("click", () => {
            document.getElementById('report' + clear.parentNode.dataset.reportid).remove();
        });
    });
});


//# sourceMappingURL=admin.js.map