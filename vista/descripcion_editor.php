<div class="rich-description-editor">
  <div class="rich-description-toolbar" role="toolbar" aria-label="Formato de la descripción">
    <button type="button" data-rich-command="bold" title="Negrita" aria-label="Negrita"><strong>N</strong></button>
    <button type="button" data-rich-command="italic" title="Cursiva" aria-label="Cursiva"><em>C</em></button>
    <button type="button" data-rich-command="underline" title="Subrayado" aria-label="Subrayado"><u>S</u></button>
    <button type="button" data-rich-command="formatBlock" data-rich-value="h3" title="Título" aria-label="Título">Título</button>
    <button type="button" data-rich-command="insertUnorderedList" title="Lista" aria-label="Lista con viñetas">• Lista</button>
    <button type="button" data-rich-command="insertOrderedList" title="Lista numerada" aria-label="Lista numerada">1. Lista</button>
  </div>
  <div class="rich-description-content" contenteditable="true" role="textbox" aria-multiline="true" aria-label="Descripción con formato"><?= $editorContent ?></div>
  <textarea class="rich-description-source" name="description" placeholder="Describe el juego, la entrega y las reglas..."><?= h($editorValue) ?></textarea>
  <p class="small muted mb-0">Selecciona el texto para aplicar negrita, cursiva, títulos o listas. El formato se verá en la tarjeta del juego.</p>
</div>
