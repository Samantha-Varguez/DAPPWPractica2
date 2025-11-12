<?php


$host = "localhost";
$dbname = "agenda";
$user = "postgres";
$pass = "postgres";

$conn = new PDO("pgsql:host=$host;dbname=$dbname", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
]);

if (isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'create') {
        $stmt = $conn->prepare("INSERT INTO contactos (clave, nombre, telefono, direccion) VALUES (:clave, :nombre, :telefono, :direccion)");
        $stmt->execute([
            ':clave' => $_POST['clave'],
            ':nombre' => $_POST['nombre'],
            ':telefono' => $_POST['telefono'],
            ':direccion' => $_POST['direccion']
        ]);
        echo json_encode(["status" => "ok"]);
        exit;
    }

    if ($action === 'read') {
        $search = $_POST['search'] ?? '';
        if ($search !== '') {
            $stmt = $conn->prepare("SELECT * FROM contactos WHERE clave::text ILIKE :s OR nombre ILIKE :s ORDER BY clave ASC");
            $stmt->execute([":s" => "%$search%"]);
        } else {
            $stmt = $conn->query("SELECT * FROM contactos ORDER BY clave ASC");
        }
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit;
    }

    if ($action === 'update') {
        $stmt = $conn->prepare("UPDATE contactos SET nombre=:nombre, telefono=:telefono, direccion=:direccion WHERE clave=:clave");
        $stmt->execute([
            ':clave' => $_POST['clave'],
            ':nombre' => $_POST['nombre'],
            ':telefono' => $_POST['telefono'],
            ':direccion' => $_POST['direccion']
        ]);
        echo json_encode(["status" => "ok"]);
        exit;
    }

    if ($action === 'delete') {
        $stmt = $conn->prepare("DELETE FROM contactos WHERE clave=:clave");
        $stmt->execute([":clave" => $_POST['clave']]);
        echo json_encode(["status" => "ok"]);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>CRUD con PHP </title>
  <style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    table { border-collapse: collapse; width: 100%; margin-top: 10px; }
    th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
    th { background: #eee; }
    input[type="text"], input[type="number"] { padding: 5px; }
    .form-inline { display: flex; gap: 10px; margin-bottom: 10px; }
    .actions button { margin-right: 5px; }
  </style>
</head>
<body>
  <h2>CRUD PHP</h2>

  <!-- Search -->
  <input type="text" id="search" placeholder="Buscar por clave o nombre...">

  <!-- Formulario de creación/edición -->
   <h3>Nuevo elemento</h3>
  <div class="form-inline">
    <input type="number" id="clave" placeholder="Clave">
    <input type="text" id="nombre" placeholder="Nombre">
    <input type="text" id="telefono" placeholder="Teléfono">
    <input type="text" id="direccion" placeholder="Dirección">
    <button onclick="saveContact()">Guardar</button>
  </div>

  <!-- Tabla -->
  <table>
    <thead>
      <tr>
        <th>Clave</th>
        <th>Nombre</th>
        <th>Teléfono</th>
        <th>Dirección</th>
        <th>Opciones</th>
      </tr>
    </thead>
    <tbody id="contactos"></tbody>
  </table>

<script>
async function fetchContacts(search = '') {
    const formData = new FormData();
    formData.append("action", "read");
    formData.append("search", search);

    const res = await fetch("crud.php", { method: "POST", body: formData });
    const data = await res.json();

    const tbody = document.getElementById("contactos");
    tbody.innerHTML = "";
    data.forEach(c => {
        const row = document.createElement("tr");
        row.innerHTML = `
          <td>${c.clave}</td>
          <td>${c.nombre}</td>
          <td>${c.telefono}</td>
          <td>${c.direccion}</td>
          <td class="actions">
            <button onclick="editContact(${c.clave}, '${c.nombre}', '${c.telefono}', '${c.direccion}')">Editar</button>
            <button onclick="deleteContact(${c.clave})">Eliminar</button>
          </td>
        `;
        tbody.appendChild(row);
    });
}

async function saveContact() {
    const clave = document.getElementById("clave").value;
    const nombre = document.getElementById("nombre").value;
    const telefono = document.getElementById("telefono").value;
    const direccion = document.getElementById("direccion").value;

    if (!clave || !nombre) {
        alert("Clave y nombre son obligatorios");
        return;
    }

    const formData = new FormData();
    formData.append("action", "update");
    formData.append("clave", clave);
    formData.append("nombre", nombre);
    formData.append("telefono", telefono);
    formData.append("direccion", direccion);

    const existingRow = [...document.querySelectorAll("#contactos tr td:first-child")]
        .some(td => td.innerText == clave);

    if (!existingRow) formData.set("action", "create");

    await fetch("crud.php", { method: "POST", body: formData });
    clearForm();
    fetchContacts(document.getElementById("search").value);
}

function editContact(clave, nombre, telefono, direccion) {
    document.getElementById("clave").value = clave;
    document.getElementById("nombre").value = nombre;
    document.getElementById("telefono").value = telefono;
    document.getElementById("direccion").value = direccion;
}

async function deleteContact(clave) {
    if (!confirm("¿Eliminar este contacto?")) return;
    const formData = new FormData();
    formData.append("action", "delete");
    formData.append("clave", clave);
    await fetch("crud.php", { method: "POST", body: formData });
    fetchContacts(document.getElementById("search").value);
}

function clearForm() {
    document.getElementById("clave").value = "";
    document.getElementById("nombre").value = "";
    document.getElementById("telefono").value = "";
    document.getElementById("direccion").value = "";
}

document.getElementById("search").addEventListener("input", (e) => {
    fetchContacts(e.target.value);
});

fetchContacts();
</script>
</body>
</html>
