(() => {
    const form = document.querySelector('#static-page-form');
    const blockList = document.querySelector('#builder-blocks');
    const preview = document.querySelector('#builder-preview');
    const blockInput = document.querySelector('#page-builder-data');
    const fileSelect = document.querySelector('#page-file-select');
    if (!form || !blockList || !preview || !blockInput || !fileSelect) return;

    const initialData = document.querySelector('#builder-initial-data');
    let blocks = [];
    try {
        blocks = JSON.parse(initialData?.textContent || '[]');
        if (!Array.isArray(blocks)) blocks = [];
    } catch {
        blocks = [];
    }

    const fieldsByType = {
        hero: [['title', 'Заголовок'], ['text', 'Текст']],
        text: [['title', 'Заголовок'], ['text', 'Текст']],
        image: [['src', 'Путь изображения (/assets/...)'], ['alt', 'Описание']],
        button: [['label', 'Текст кнопки'], ['href', 'Ссылка']],
    };

    const createElement = (tag, className, text) => {
        const element = document.createElement(tag);
        if (className) element.className = className;
        if (text !== undefined) element.textContent = text;
        return element;
    };

    const updatePreview = () => {
        preview.replaceChildren();
        for (const block of blocks) {
            const section = createElement('section', `preview-${block.type}`);
            if (block.type === 'hero' || block.type === 'text') {
                if (block.title) section.append(createElement(block.type === 'hero' ? 'h2' : 'h3', '', block.title));
                if (block.text) section.append(createElement('p', '', block.text));
            } else if (block.type === 'image') {
                if (block.src && block.src.startsWith('/assets/') && !block.src.includes('..')) {
                    const image = createElement('img');
                    image.src = block.src;
                    image.alt = block.alt || '';
                    section.append(image);
                } else {
                    section.append(createElement('span', '', block.alt || 'Изображение из /assets/'));
                }
            } else if (block.type === 'button') {
                section.append(createElement('span', 'preview-button', block.label || 'Кнопка'));
                if (block.href) section.append(createElement('small', '', block.href));
            }
            preview.append(section);
        }
    };

    const renderBlocks = () => {
        blockList.replaceChildren();
        blocks.forEach((block, index) => {
            const card = createElement('article', 'builder-block');
            card.draggable = true;
            card.dataset.blockIndex = String(index);

            const heading = createElement('div', 'builder-block-heading');
            heading.append(createElement('span', 'builder-grip', '⠿'));
            heading.append(createElement('strong', '', block.type.toUpperCase()));
            const remove = createElement('button', 'builder-remove', 'Удалить');
            remove.type = 'button';
            remove.addEventListener('click', () => {
                blocks.splice(index, 1);
                renderBlocks();
            });
            heading.append(remove);
            card.append(heading);

            for (const [field, labelText] of fieldsByType[block.type] || []) {
                const label = createElement('label', 'builder-field');
                label.append(createElement('span', '', labelText));
                const control = field === 'text'
                    ? createElement('textarea', '')
                    : createElement('input', '');
                if (control instanceof HTMLInputElement) control.type = 'text';
                control.value = block[field] || '';
                control.addEventListener('input', () => {
                    blocks[index][field] = control.value;
                    updatePreview();
                });
                label.append(control);
                card.append(label);
            }

            card.addEventListener('dragstart', (event) => {
                if (!event.dataTransfer) return;
                event.dataTransfer.setData('text/builder-index', String(index));
                event.dataTransfer.effectAllowed = 'move';
                card.classList.add('is-dragging');
            });
            card.addEventListener('dragend', () => card.classList.remove('is-dragging'));
            card.addEventListener('dragover', (event) => event.preventDefault());
            card.addEventListener('drop', (event) => {
                event.preventDefault();
                const rawIndex = event.dataTransfer?.getData('text/builder-index');
                if (!rawIndex) return;
                const sourceIndex = Number(rawIndex);
                if (!Number.isInteger(sourceIndex) || sourceIndex < 0 || sourceIndex >= blocks.length || sourceIndex === index) return;
                const [moved] = blocks.splice(sourceIndex, 1);
                blocks.splice(index, 0, moved);
                renderBlocks();
            });
            blockList.append(card);
        });
        updatePreview();
    };

    document.querySelectorAll('[data-add-block]').forEach((button) => {
        button.addEventListener('click', () => {
            const type = button.dataset.addBlock;
            const initial = { type };
            for (const [field] of fieldsByType[type] || []) initial[field] = '';
            if (fieldsByType[type]) {
                blocks.push(initial);
                renderBlocks();
            }
        });
    });

    document.querySelectorAll('[data-editor-tab]').forEach((button) => {
        button.addEventListener('click', () => {
            document.querySelectorAll('[data-editor-tab]').forEach((tab) => tab.classList.toggle('is-active', tab === button));
            document.querySelectorAll('[data-editor-pane]').forEach((pane) => {
                const active = pane.dataset.editorPane === button.dataset.editorTab;
                pane.hidden = !active;
                pane.classList.toggle('is-active', active);
            });
        });
    });

    document.querySelectorAll('[data-save-mode]').forEach((button) => {
        button.addEventListener('click', () => {
            document.querySelector('#page-edit-mode').value = button.dataset.saveMode;
            if (button.dataset.saveMode === 'builder') blockInput.value = JSON.stringify(blocks);
        });
    });

    document.querySelectorAll('[data-page-file]').forEach((file) => {
        file.addEventListener('dragstart', (event) => {
            event.dataTransfer?.setData('text/page-file', file.dataset.pageFile || '');
            if (event.dataTransfer) event.dataTransfer.effectAllowed = 'copy';
        });
    });
    fileSelect.addEventListener('dragover', (event) => event.preventDefault());
    fileSelect.addEventListener('drop', (event) => {
        event.preventDefault();
        const value = event.dataTransfer?.getData('text/page-file');
        if (value && [...fileSelect.options].some((option) => option.value === value)) {
            fileSelect.value = value;
            fileSelect.dispatchEvent(new Event('change', { bubbles: true }));
        }
    });

    renderBlocks();
})();
