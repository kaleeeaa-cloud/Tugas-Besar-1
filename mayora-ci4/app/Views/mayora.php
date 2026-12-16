<!DOCTYPE html> 
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Mayora – Manufacturing Production Monitoring System</title>
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <link rel="stylesheet" href="<?= base_url('style.css') ?>">
</head>
<body>
  <div id="root"></div>
  <div id="toast"></div>
  <script>window.MAYORA_API = <?= json_encode(rtrim(base_url('api'), '/'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
  <script src="<?= base_url('script.js') ?>"></script>
</body>
</html>
<!--- kerangka/wadah kosong, buat manggil style.css yg di line 10, buat siapin wadah kosng. trs manggl script.js -->