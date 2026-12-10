<?php
// Lektionen der eingeloggten Lehrperson (nicht nur Admin).
require_once __DIR__ . '/db.php';
if (empty($_SESSION['loggedin'])) { header('Location: login.html'); exit; }
$csrfToken   = csrf_token();
$teacherCode = $_SESSION['teacher_code'] ?? '';
$me = current_teacher_id();

$base = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http')
      . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');

$conn = db();
$lessons = [];
$stmt = $conn->prepare("SELECT l.id, l.code, l.title, l.feedback_question, l.lernziele, l.created_at, l.analysis_requested, l.last_report_url, l.last_report_at, l.is_hidden, l.form_type,
                               l.last_error, l.last_error_at,
                               (SELECT COUNT(*) FROM submissions s WHERE s.lesson_id = l.id) AS n
                        FROM lessons l WHERE l.teacher_id = ? ORDER BY l.is_hidden ASC, l.created_at DESC");
$stmt->bind_param('i', $me);
$stmt->execute();
$res = $stmt->get_result();
$nHidden = 0;
while ($row = $res->fetch_assoc()) { $lessons[] = $row; if ($row['is_hidden']) { $nHidden++; } }
$stmt->close();
$conn->close();

function h($s) { return htmlspecialchars((string) $s, ENT_QUOTES); }
$formTypes = form_types();
// <option>-Liste fuer das Antworttool; '' = Schueler waehlen selbst auf der Startseite.
function form_type_options(array $formTypes, ?string $selected): string {
    $html = '<option value="">Schüler wählen selbst</option>';
    foreach ($formTypes as $key => $label) {
        $sel = ($selected === $key) ? ' selected' : '';
        $html .= '<option value="' . h($key) . '"' . $sel . '>' . h($label) . '</option>';
    }
    return $html;
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?php echo h($csrfToken); ?>">
  <title>Lektionen – KSS COLLECT &amp; CONNECT</title>
  <link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/style.css" rel="stylesheet">
  <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
  <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.bundle.min.js"></script>
  <style>
    .container { max-width:1000px; }
    .table td, .table th { vertical-align:middle; font-size:13px; }
    .link-box { font-size:12px; color:#495057; word-break:break-all; }
    .code-chip { background:#495057; color:#fff; padding:0.15rem 0.5rem; border-radius:10px; font-weight:600; font-size:12px; }
  </style>
</head>
<body>
  <div class="container">
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
      <h1 class="mb-0">Meine Lektionen</h1>
      <div>
        <button class="btn btn-outline-secondary btn-sm" data-toggle="modal" data-target="#helpModal">❓ Hilfe</button>
        <a href="admin.php" class="btn btn-secondary btn-sm">← Admin</a>
      </div>
    </div>

    <div class="form-section">
      <h5>Neue Lektion</h5>
      <form id="addForm" class="form-row align-items-end">
        <div class="col-md-4 mb-2"><label>Titel der Lektion</label><input class="form-control form-control-sm" id="addTitle" placeholder="z.B. Ablativus Absolutus – Einführung" required></div>
        <div class="col-md-3 mb-2"><label>Antworttool</label>
          <select class="form-control form-control-sm" id="addFormType"><?php echo form_type_options($formTypes, null); ?></select></div>
        <div class="col-md-5 mb-2"><label>Frage / Aufgabe <span class="text-muted">(optional)</span></label>
          <textarea class="form-control form-control-sm" id="addQuestion" rows="1" maxlength="500" placeholder="z.B. Beschreibe die Stunde in 3 Wörtern – oder die Aufgabe"></textarea></div>
        <div class="col-md-12 mb-2"><label>Lernziele <span class="text-muted">(optional, eines pro Zeile – für den KI-Lernziel-Abgleich)</span></label>
          <textarea class="form-control form-control-sm" id="addObjectives" rows="2" maxlength="2000" placeholder="z.B. Ich kann den Ablativus Absolutus erkennen.&#10;Ich kann ihn sinngemäß übersetzen."></textarea></div>
        <div class="col-md-2 offset-md-10 mb-2"><button class="btn btn-primary btn-sm btn-block" type="submit">Anlegen</button></div>
      </form>
    </div>

    <?php if ($nHidden): ?>
      <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" id="showHidden">
        <label class="form-check-label" for="showHidden">Ausgeblendete Lektionen anzeigen (<?php echo (int) $nHidden; ?>)</label>
      </div>
    <?php endif; ?>
    <div class="table-responsive">
      <table class="table table-striped">
        <thead><tr><th>Lektion, Antworttool &amp; Frage/Aufgabe</th><th>Code</th><th>Link für diese Lektion</th><th>Auswertung</th><th style="width:1%"></th></tr></thead>
        <tbody>
        <?php if (!$lessons): ?>
          <tr><td colspan="5" class="text-center text-muted">Noch keine Lektionen. Lege oben eine an.</td></tr>
        <?php endif; ?>
        <?php foreach ($lessons as $l):
            $link = $base . '/?t=' . rawurlencode($teacherCode) . '&l=' . rawurlencode($l['code']); ?>
          <tr data-id="<?php echo (int) $l['id']; ?>" data-n="<?php echo (int) $l['n']; ?>"<?php if ($l['is_hidden']): ?> class="row-hidden" style="display:none; opacity:.6;"<?php endif; ?>>
            <td style="min-width:260px">
              <?php if ($l['is_hidden']): ?><span class="badge badge-secondary mb-1">ausgeblendet</span><?php endif; ?>
              <input class="form-control form-control-sm edit-title mb-1" value="<?php echo h($l['title']); ?>" placeholder="Titel">
              <select class="form-control form-control-sm edit-formtype mb-1"><?php echo form_type_options($formTypes, $l['form_type']); ?></select>
              <textarea class="form-control form-control-sm edit-question" rows="2" maxlength="500" placeholder="Frage / Aufgabe (optional)"><?php echo h($l['feedback_question']); ?></textarea>
              <textarea class="form-control form-control-sm edit-objectives mt-1" rows="2" maxlength="2000" placeholder="Lernziele (optional, eines pro Zeile – KI-Abgleich)"><?php echo h($l['lernziele']); ?></textarea>
            </td>
            <td><span class="code-chip"><?php echo h($l['code']); ?></span></td>
            <td>
              <span class="link-box"><?php echo h($link); ?></span>
              <button class="btn btn-link btn-sm p-0 copy-link" data-link="<?php echo h($link); ?>">kopieren</button>
            </td>
            <td>
              <?php if (!empty($l['analysis_requested'])): ?>
                <span class="badge badge-warning">⏳ angefordert</span>
              <?php elseif (!empty($l['last_error'])): ?>
                <span class="badge badge-danger" title="<?php echo h($l['last_error']); ?>">❌ fehlgeschlagen</span>
                <div class="text-muted" style="font-size:11px; max-width:260px;">
                  <?php echo h($l['last_error']); ?>
                  <?php if ($l['last_error_at']): ?>(<?php echo h(date('d.m.Y H:i', strtotime($l['last_error_at']))); ?>)<?php endif; ?>
                </div>
                <?php if (!empty($l['last_report_url'])): ?>
                  <a href="<?php echo h($l['last_report_url']); ?>" target="_blank" rel="noopener"
                     class="btn btn-link btn-sm p-0">📄 älterer Bericht</a>
                <?php endif; ?>
                <button class="btn btn-link btn-sm p-0 act-req">erneut anfordern</button>
              <?php elseif (!empty($l['last_report_url'])): ?>
                <a href="<?php echo h($l['last_report_url']); ?>" target="_blank" rel="noopener"
                   class="btn btn-outline-success btn-sm">📄 Bericht ansehen</a>
                <?php if ($l['last_report_at']): ?>
                  <div class="text-muted" style="font-size:11px;"><?php echo h(date('d.m.Y H:i', strtotime($l['last_report_at']))); ?></div>
                <?php endif; ?>
                <button class="btn btn-link btn-sm p-0 act-req">neu anfordern</button>
              <?php else: ?>
                <button class="btn btn-outline-info btn-sm act-req">KI-Auswertung anfordern</button>
              <?php endif; ?>
            </td>
            <td class="text-nowrap">
              <button class="btn btn-outline-primary btn-sm act-save">Speichern</button>
              <?php if (in_array($l['form_type'], [null, 'feedback', 'aufgabe'], true)): ?>
                <a class="btn btn-outline-secondary btn-sm" target="_blank" rel="noopener"
                   href="feedback_view.php?lesson=<?php echo (int) $l['id']; ?><?php echo $l['form_type'] === 'aufgabe' ? '&type=aufgabe' : ''; ?>">🖥 Beamer</a>
              <?php endif; ?>
              <button class="btn btn-outline-secondary btn-sm act-hide" data-hidden="<?php echo $l['is_hidden'] ? 0 : 1; ?>"><?php echo $l['is_hidden'] ? 'Einblenden' : 'Ausblenden'; ?></button>
              <button class="btn btn-outline-danger btn-sm act-del">Löschen</button>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="modal fade" id="helpModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Lektionen</h5>
      <button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <div class="modal-body" style="font-size:14px;">
      <ul class="pl-3 mb-0">
        <li>Lege pro Unterrichtsstunde eine Lektion an (z.B. das Thema).</li>
        <li>Teile den <strong>Lektions-Link</strong> mit deiner Klasse (statt des allgemeinen Links). Antworten werden dann dieser Lektion zugeordnet.</li>
        <li>Das <strong>Antworttool</strong> legt fest, was die Schüler über den Lektions-Link sehen: direkt das gewählte Formular statt der Auswahlseite. <strong>Feedback</strong> ist für Rückmeldungen zum Unterricht, <strong>Aufgabe</strong> für Antworten auf eine inhaltliche Aufgabe (ein Textfeld). Bei „Schüler wählen selbst" erscheint wie bisher die Auswahl.</li>
        <li>Die <strong>Frage / Aufgabe</strong> (optional) steht über dem Eingabefeld – z.B. „Beschreibe die Stunde in 3 Wörtern" (Feedback, ideal für die Wortwolke) oder die Aufgabenstellung (Aufgabe). Sie geht auch an die KI-Auswertung. Alles lässt sich jederzeit ändern und mit „Speichern" übernehmen.</li>
        <li>Die <strong>Lernziele</strong> (optional, eines pro Zeile) gehen ebenfalls an die KI-Auswertung: Der Bericht enthält dann einen <strong>Lernziel-Abgleich</strong> – pro Ziel, ob es laut den Rückmeldungen „erreicht", „teilweise" oder „offen" ist, mit Belegen. Ohne Lernziele entfällt dieser Abschnitt einfach.</li>
        <li><strong>KI-Auswertung anfordern</strong> markiert die Lektion – dein Auswertungs-Server holt sie ab (i.d.R. wenige Minuten) und legt den Bericht in deinem Ordner ab. Sobald er fertig ist, erscheint hier ein Link „📄 Bericht ansehen" (falls dein Server das Web-Frontend anbietet). Schlägt die Auswertung fehl, steht hier „❌ fehlgeschlagen" mit dem Grund – dann einfach erneut anfordern.</li>
        <li><strong>🖥 Beamer</strong> zeigt die Antworten dieser Lektion als Karten oder Wortwolke – bei „Aufgabe" mit der Aufgabenstellung darüber.</li>
        <li><strong>Ausblenden</strong> nimmt die Lektion samt ihren Antworten aus Admin-Liste, Beamer und KI-Auswertung heraus – nichts geht verloren, mit „Einblenden" ist alles wieder da. Ausgeblendete Lektionen siehst du hier über die Checkbox; im Admin lassen sie sich weiterhin exportieren.</li>
        <li><strong>Löschen</strong> entfernt die Lektion <strong>und alle zugehörigen Antworten unwiderruflich</strong>.</li>
      </ul>
    </div>
  </div></div></div>

  <footer>© 2025 Daniel Rutz. Alle Rechte vorbehalten.</footer>

  <script>
    var csrf = document.querySelector('meta[name="csrf-token"]').content;
    function post(data){ return $.ajax({url:'lesson_manage.php', type:'POST', dataType:'json', headers:{'X-CSRF-TOKEN':csrf}, data:data}); }

    $('#addForm').on('submit', function(e){ e.preventDefault();
      post({ action:'add', title:$('#addTitle').val(), question:$('#addQuestion').val(), lernziele:$('#addObjectives').val(), form_type:$('#addFormType').val() })
        .done(function(r){ if(r.success){ location.reload(); } else { alert(r.message); } })
        .fail(function(){ alert('Fehler.'); });
    });
    $('.act-save').on('click', function(){
      var tr=$(this).closest('tr');
      post({ action:'edit', id:tr.data('id'), title:tr.find('.edit-title').val(), question:tr.find('.edit-question').val(), lernziele:tr.find('.edit-objectives').val(), form_type:tr.find('.edit-formtype').val() })
        .done(function(r){ if(r.success){ location.reload(); } else { alert(r.message); } });
    });
    $('.act-del').on('click', function(){
      var tr=$(this).closest('tr');
      var n=tr.data('n');
      if(!confirm('Diese Lektion UND ihre '+n+' Antwort(en) unwiderruflich löschen?\n(Zum Verstecken ohne Datenverlust: „Ausblenden“)')) return;
      post({ action:'delete', id:tr.data('id') })
        .done(function(r){ if(r.success){ location.reload(); } else { alert(r.message); } });
    });
    $('.act-hide').on('click', function(){
      var tr=$(this).closest('tr');
      post({ action:'hide', id:tr.data('id'), hidden:$(this).data('hidden') })
        .done(function(r){ if(r.success){ location.reload(); } else { alert(r.message); } });
    });
    $('#showHidden').on('change', function(){ $('.row-hidden').toggle(this.checked); });
    $('.act-req').on('click', function(){
      var tr=$(this).closest('tr');
      post({ action:'request', id:tr.data('id') })
        .done(function(r){ if(r.success){ location.reload(); } else { alert(r.message); } });
    });
    $('.copy-link').on('click', function(){
      var l=$(this).data('link');
      navigator.clipboard.writeText(l).then(function(){}, function(){ prompt('Link kopieren:', l); });
      var b=$(this); b.text('kopiert!'); setTimeout(function(){ b.text('kopieren'); }, 1500);
    });
  </script>
</body>
</html>
