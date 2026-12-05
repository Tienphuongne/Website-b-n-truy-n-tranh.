<section class="admin-panel admin-form-panel">
    <div class="admin-panel-heading"><div><h2><?= e($title) ?></h2><p>Các trường bắt buộc được đánh dấu theo biểu mẫu.</p></div><a href="<?= e(url('admin/' . ($_GET['resource'] ?? ''))) ?>">← Quay lại danh sách</a></div>
    <?php if (empty($databaseError)): ?>
        <form method="post" enctype="multipart/form-data" action="<?= e(url('admin/' . ($_GET['resource'] ?? '') . '/' . ($_GET['task'] ?? '') . (isset($_GET['id']) ? '?id=' . (int) $_GET['id'] : ''))) ?>" class="admin-data-form">
            <?= csrf_field() ?>
            <?php
            $formValues = $record;
            foreach (($definition['fields'] ?? []) as $formField) {
                if (
                    $formField['type'] === 'select'
                    && (!isset($formValues[$formField['name']]) || $formValues[$formField['name']] === '')
                    && isset($formField['default'])
                ) {
                    $formValues[$formField['name']] = $formField['default'];
                }
            }
            ?>
            <?php foreach (($definition['fields'] ?? []) as $field): ?>
                <?php
                $value = $formValues[$field['name']] ?? '';
                $currencyCondition = $field['currency_when'] ?? null;
                $isCurrency = !empty($field['currency']) && (
                    !$currencyCondition
                    || (string) ($formValues[$currencyCondition['field']] ?? '') === $currencyCondition['value']
                );
                if ($isCurrency && $value !== '') {
                    $value = rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',');
                }
                ?>
                <?php if ($field['type'] === 'checkbox'): ?>
                    <label class="form-check admin-checkbox"><input class="form-check-input" type="checkbox" name="<?= e($field['name']) ?>" value="1" <?= !empty($value) ? 'checked' : '' ?>><span class="form-check-label"><?= e($field['label']) ?></span></label>
                <?php elseif ($field['type'] === 'textarea'): ?>
                    <label class="form-label" for="field-<?= e($field['name']) ?>"><?= e($field['label']) ?></label>
                    <textarea class="form-control mb-3" id="field-<?= e($field['name']) ?>" name="<?= e($field['name']) ?>" rows="4" <?= !empty($field['required']) ? 'required' : '' ?>><?= e($value) ?></textarea>
                <?php elseif ($field['type'] === 'foreign'): ?>
                    <label class="form-label" for="field-<?= e($field['name']) ?>"><?= e($field['label']) ?></label>
                    <select class="form-select mb-3" id="field-<?= e($field['name']) ?>" name="<?= e($field['name']) ?>">
                        <option value="">Không chọn</option>
                        <?php foreach (($formOptions[$field['table']] ?? []) as $option): ?><option value="<?= (int) $option['id'] ?>" <?= (string) $value === (string) $option['id'] ? 'selected' : '' ?>><?= e($option['name']) ?></option><?php endforeach; ?>
                    </select>
                <?php elseif ($field['type'] === 'genres'): ?>
                    <label class="form-label"><?= e($field['label']) ?></label>
                    <?php $selectedGenres = array_map('intval', (array) $value); ?>
                    <div class="d-flex flex-wrap gap-3 mb-3">
                        <?php foreach (($formOptions[$field['table']] ?? []) as $option): ?><label class="form-check admin-checkbox"><input class="form-check-input" type="checkbox" name="<?= e($field['name']) ?>[]" value="<?= (int) $option['id'] ?>" <?= in_array((int) $option['id'], $selectedGenres, true) ? 'checked' : '' ?>><span class="form-check-label"><?= e($option['name']) ?></span></label><?php endforeach; ?>
                    </div>
                <?php elseif ($field['type'] === 'select'): ?>
                    <label class="form-label" for="field-<?= e($field['name']) ?>"><?= e($field['label']) ?></label>
                    <select class="form-select mb-3" id="field-<?= e($field['name']) ?>" name="<?= e($field['name']) ?>" required>
                        <?php if (($_GET['resource'] ?? '') === 'reviews' && $field['name'] === 'status' && !array_key_exists((string) $value, $field['options'])): ?><option value="" selected disabled>Chọn trạng thái</option><?php endif; ?>
                        <?php foreach ($field['options'] as $option => $label): ?><option value="<?= e($option) ?>" <?= (string) $value === (string) $option ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                    </select>
                <?php elseif ($field['type'] === 'images'): ?>
                    <?php if (!empty($record['_images'])): ?>
                        <label class="form-label"><?= e($field['label']) ?></label>
                        <div class="admin-thumb-grid mb-3">
                            <?php foreach ($record['_images'] as $image): ?>
                                <label class="admin-thumb">
                                    <?php $adminImageUrl = product_image_url($image['image_path'] ?? ''); ?>
                                    <?php if ($adminImageUrl !== ''): ?>
                                        <img src="<?= e($adminImageUrl) ?>" alt="Ảnh sản phẩm" loading="lazy" onerror="this.dataset.fallbackApplied='1';this.classList.add('img-load-failed');">
                                    <?php else: ?>
                                        <span class="cover-placeholder" aria-hidden="true"><span>✦</span></span>
                                    <?php endif; ?>
                                    <span><input type="checkbox" name="remove_images[]" value="<?= (int) $image['id'] ?>"> Xóa ảnh này</span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php elseif ($field['type'] === 'file' || $field['type'] === 'file-multiple'): ?>
                    <label class="form-label" for="field-<?= e($field['name']) ?>"><?= e($field['label']) ?></label>
                    <?php if ($field['type'] === 'file' && !empty($record[$field['column'] ?? ''])): ?>
                        <?php $adminCoverUrl = product_image_url($record[$field['column']]); ?>
                        <?php if ($adminCoverUrl !== ''): ?>
                            <div class="admin-cover-preview"><img src="<?= e($adminCoverUrl) ?>" alt="Ảnh hiện tại" loading="lazy" onerror="this.dataset.fallbackApplied='1';this.classList.add('img-load-failed');"></div>
                        <?php endif; ?>
                    <?php endif; ?>
                    <input class="form-control mb-3" id="field-<?= e($field['name']) ?>" type="file" name="<?= e($field['name']) ?><?= $field['type'] === 'file-multiple' ? '[]' : '' ?>" accept="<?= e($field['accept'] ?? 'image/*') ?>" <?= $field['type'] === 'file-multiple' ? 'multiple' : '' ?>>
                <?php elseif ($field['type'] === 'number' && (!empty($field['currency']) || $currencyCondition)): ?>
                    <label class="form-label" for="field-<?= e($field['name']) ?>"><?= e($field['label']) ?></label>
                    <div class="input-group mb-3">
                        <input class="form-control" id="field-<?= e($field['name']) ?>" type="<?= $isCurrency ? 'text' : 'number' ?>" name="<?= e($field['name']) ?>" value="<?= e($value) ?>" <?= !empty($field['required']) ? 'required' : '' ?> <?= $isCurrency ? 'inputmode="decimal"' : 'step="any" min="0"' ?> data-admin-currency-input <?= $currencyCondition ? 'data-admin-currency-when="' . e($currencyCondition['field'] . '=' . $currencyCondition['value']) . '"' : '' ?>>
                        <span class="input-group-text" <?= $currencyCondition ? 'data-admin-currency-unit' : '' ?>><?= $isCurrency ? '₫' : '%' ?></span>
                    </div>
                <?php else: ?>
                    <?php if ($field['type'] === 'datetime-local' && $value): $value = str_replace(' ', 'T', substr($value, 0, 16)); endif; ?>
                    <label class="form-label" for="field-<?= e($field['name']) ?>"><?= e($field['label']) ?></label>
                    <input class="form-control mb-3" id="field-<?= e($field['name']) ?>" type="<?= e($field['type']) ?>" name="<?= e($field['name']) ?>" value="<?= e($value) ?>" <?= !empty($field['required']) ? 'required' : '' ?> <?= $field['type'] === 'number' ? 'step="any" min="0"' : '' ?>>
                <?php endif; ?>
            <?php endforeach; ?>
            <div class="admin-form-actions"><button class="btn btn-primary" type="submit">Lưu thay đổi</button><a class="btn btn-outline-secondary" href="<?= e(url('admin/' . ($_GET['resource'] ?? ''))) ?>">Hủy</a></div>
        </form>
    <?php endif; ?>
</section>
