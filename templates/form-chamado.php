<?php // Formulário usado em "novo" e "editar". Espera $v (valores), $erros e $rotulo_botao. ?>
<form method="post" novalidate class="bg-white p-3 border rounded">
  <?= campo_csrf() ?>
  <div class="mb-3">
    <label for="titulo" class="form-label">Título</label>
    <input type="text" class="form-control<?= classe_erro($erros, 'titulo') ?>" id="titulo" name="titulo" maxlength="150" value="<?= e($v['titulo']) ?>">
    <div class="invalid-feedback"><?= e($erros['titulo'] ?? '') ?></div>
  </div>
  <div class="mb-3">
    <label for="descricao" class="form-label">Descrição do problema</label>
    <textarea class="form-control<?= classe_erro($erros, 'descricao') ?>" id="descricao" name="descricao" rows="5" maxlength="5000"><?= e($v['descricao']) ?></textarea>
    <div class="invalid-feedback"><?= e($erros['descricao'] ?? '') ?></div>
  </div>
  <div class="row">
    <div class="col-md-6 mb-3">
      <label for="categoria" class="form-label">Categoria</label>
      <select class="form-select<?= classe_erro($erros, 'categoria') ?>" id="categoria" name="categoria">
        <option value="">Escolha...</option>
        <?php foreach (CATEGORIAS as $k => $r): ?>
          <option value="<?= e($k) ?>" <?= $v['categoria'] === $k ? 'selected' : '' ?>><?= e($r) ?></option>
        <?php endforeach; ?>
      </select>
      <div class="invalid-feedback"><?= e($erros['categoria'] ?? '') ?></div>
    </div>
    <div class="col-md-6 mb-3">
      <label for="prioridade" class="form-label">Prioridade</label>
      <select class="form-select<?= classe_erro($erros, 'prioridade') ?>" id="prioridade" name="prioridade">
        <option value="">Escolha...</option>
        <?php foreach (PRIORIDADES as $k => $r): ?>
          <option value="<?= e($k) ?>" <?= $v['prioridade'] === $k ? 'selected' : '' ?>><?= e($r) ?></option>
        <?php endforeach; ?>
      </select>
      <div class="invalid-feedback"><?= e($erros['prioridade'] ?? '') ?></div>
    </div>
  </div>
  <button class="btn btn-primary"><?= e($rotulo_botao) ?></button>
  <a class="btn btn-link" href="<?= e(url('index.php')) ?>">Cancelar</a>
</form>
