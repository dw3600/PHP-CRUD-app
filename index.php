<?php
/* Author: Cozy👽 https://github.com/ItsCosmas */
include_once ('backend/connection.php');
include_once ('backend/functions/main.php');

$theNotes = new Main;
$check = new Main;

// ✅ Verificación de sesión
$check_login = $check->logged_in();
if ($check_login === false) {
    header('Location: backend/login.php');
    exit;
}

/* ==========================================================
   BÚSQUEDA + PAGINACIÓN (PDO)
   Tabla: notes
   Columnas: noteID, noteTitle, noteContent, noteDate
   ========================================================== */
$q      = isset($_GET['q']) ? trim($_GET['q']) : '';
$limit  = 5;                                   // ← cuántas notas por página
$page   = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

// Construir filtro de búsqueda
$where  = '';
$params = [];
if ($q !== '') {
    $where = " WHERE noteTitle LIKE :q OR noteContent LIKE :q ";
    $params[':q'] = "%{$q}%";
}

// Total de filas (para calcular páginas)
$stmt = $pdo->prepare("SELECT COUNT(*) FROM notes" . $where);
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();
$pages = (int)ceil($total / $limit);

// Traer filas paginadas (ordena por fecha descendente)
$sql = "SELECT noteID, noteTitle, noteContent, noteDate
        FROM notes
        {$where}
        ORDER BY noteDate DESC
        LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);

// Bind de búsqueda si aplica
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v, PDO::PARAM_STR);
}
// Bind de paginación
$stmt->bindValue(':limit',  $limit,  PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();
$notes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>CRUD</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" type="text/css" media="screen" href="CSS/style.css" />
    <script src="main.js"></script>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0/css/bootstrap.min.css" integrity="sha384-Gn5384xqQ1aoWXA+058RXPxPg6fy4IWvTNh0E263XmFcJlSAwiGgFAW/dAiS6JXm" crossorigin="anonymous">
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.1.0/css/all.css" integrity="sha384-lKuwvrZot6UHsBSfcMvOkWwlCMgc0TaWr+30HWe3a4ltaBwTZhyTEggF5tJv8tbt" crossorigin="anonymous">    
    <script src="https://code.jquery.com/jquery-3.2.1.slim.min.js" integrity="sha384-KJ3o2DKtIkvYIK3UENzmM7KCkRr/rE9/Qpg6aAZGJwFDMVNA/GpGFF93hXpG5KkN" crossorigin="anonymous"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.12.9/umd/popper.min.js" integrity="sha384-ApNbgh9B+Y1QKtv3Rn7W3mgPxhU9K/ScQsAP7hUibX39j7fakFPskvXusvfa0b4Q" crossorigin="anonymous"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0/js/bootstrap.min.js" integrity="sha384-JZR6Spejh4U02d8jOt6vLEHfe/JQGiRRSQQxSfFWpi1MquVdAyjUar5+76PVCmYl" crossorigin="anonymous"></script>
    <script src="ckeditor/ckeditor.js"></script> <!-- CK Editor-->
</head>
<body>
<div class="container">
  <h6>Welcome <?php echo htmlspecialchars($_SESSION['username']); ?></h6>
  <button type="button" class="btn btn-secondary" onClick="logOut()">Log Out</button>
</div>
<hr>

<div class="container">
  <!-- 🔎 Formulario de búsqueda -->
  <form method="get" class="mb-3" style="max-width:420px;">
    <div class="form-group">
      <label for="q"><strong>Buscar</strong> (título o contenido)</label>
      <input type="text" class="form-control" id="q" name="q"
             value="<?php echo htmlspecialchars($q); ?>"
             placeholder="Escribe para buscar...">
    </div>
    <button type="submit" class="btn btn-primary mt-2">Buscar</button>
    <?php if ($q !== ''): ?>
      <a href="index.php" class="btn btn-light mt-2">Limpiar</a>
    <?php endif; ?>
  </form>

  <!-- 🗂️ Tabla Bootstrap -->
  <table class="table">
    <thead>
      <tr>
        <th scope="col">note ID</th>
        <th scope="col">note Title</th>
        <th scope="col">note Content</th>
        <th scope="col">note TimeStamp</th>
        <th scope="col">Action</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!empty($notes)): ?>
        <?php foreach ($notes as $row): ?>
          <tr>
            <th scope="row"><h6><?php echo htmlspecialchars($row['noteID']); ?></h6></th>
            <td><h6><?php echo htmlspecialchars($row['noteTitle']); ?></h6></td>
            <td><?php echo $row['noteContent']; /* contenido puede traer HTML del CKEditor */ ?></td>
            <td><span><?php echo htmlspecialchars($row['noteDate']); ?></span></td>
            <td>
              <a href="backend/edit.php?noteID=<?php echo urlencode($row['noteID']); ?>">
                <button type="button" class="btn btn-primary">Edit</button>
              </a>
              <button type="button" class="btn btn-danger"
                      onClick="deleteNote(<?php echo (int)$row['noteID']; ?>)">Delete</button>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr><td colspan="5">No hay notas para mostrar.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>

  <!-- 📄 Paginación -->
  <?php if ($pages > 1): ?>
    <?php
      // Conserva la búsqueda en los enlaces
      $base = [];
      if ($q !== '') $base['q'] = $q;
    ?>
    <nav aria-label="Page navigation">
      <ul class="pagination">
        <?php if ($page > 1): 
          $prev = $base; $prev['page'] = $page - 1; ?>
          <li class="page-item"><a class="page-link" href="?<?php echo http_build_query($prev); ?>">&laquo; Anterior</a></li>
        <?php else: ?>
          <li class="page-item disabled"><span class="page-link">&laquo; Anterior</span></li>
        <?php endif; ?>

        <li class="page-item disabled"><span class="page-link">Página <?php echo $page; ?> de <?php echo $pages; ?></span></li>

        <?php if ($page < $pages): 
          $next = $base; $next['page'] = $page + 1; ?>
          <li class="page-item"><a class="page-link" href="?<?php echo http_build_query($next); ?>">Siguiente &raquo;</a></li>
        <?php else: ?>
          <li class="page-item disabled"><span class="page-link">Siguiente &raquo;</span></li>
        <?php endif; ?>
      </ul>
    </nav>
  <?php endif; ?>
</div>

<hr>

<form action="backend/submit.php" method="POST">
  <div class="container">
    <div class="col-lg-8 col-md-8 col-sm-12 col-xs-12 text-left">
      <label for="noteTitle"><h6>Note Title</h6></label><br>
      <input type="text" name="noteTitle" id="noteTitle" required><br /><br>

      <label for="editor"><h6>Note Content</h6></label><br>
      <textarea name="noteContent" id="editor" cols="30" rows="8" required></textarea><br><br>

      <button type="submit" class="btn btn-primary">Publish</button>
    </div>
  </div>
</form>

<div class="container">
  <!-- show errors if isset -->
  <?php if (isset($errors)) { echo $errors; } ?>
</div>

<script>
// CKEditor
CKEDITOR.replace('editor');

function deleteNote(x){
  var confirmDelete = confirm("Are you sure you want to delete this Note?");
  if (confirmDelete === true){
    window.location = "backend/delete.php?noteID=" + x;
  }
}
function logOut(){
  window.location = "backend/logout.php";
}
</script>
</body>
</html>