<?php
$formType = $activeTab === 'report_lost' ? 'lost' : 'found';
?>
<form method="POST" action="?tab=<?= $activeTab ?>" enctype="multipart/form-data" class="report-form" id="reportForm">
    <input type="hidden" name="action" value="report">
    <input type="hidden" name="type" value="<?= $formType ?>">

    <div class="form-grid">
        <!-- Item Name -->
        <div class="form-group full">
            <label class="form-label required">Item Name</label>
            <input type="text" name="name" required maxlength="255"
                   placeholder="e.g. Blue Samsung Galaxy S23, Brown leather wallet..." class="form-input">
        </div>

        <!-- Category -->
        <div class="form-group">
            <label class="form-label required">Category</label>
            <select name="category" class="form-input">
                <?php foreach (CATEGORIES as $val => $label): ?>
                <?php if ($val !== 'all'): ?>
                <option value="<?= $val ?>"><?= $label ?></option>
                <?php endif; ?>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Date -->
        <div class="form-group">
            <label class="form-label"><?= $formType === 'lost' ? 'Date Lost' : 'Date Found' ?></label>
            <input type="date" name="date_occurred" max="<?= date('Y-m-d') ?>" class="form-input">
        </div>

        <!-- Location -->
        <div class="form-group full">
            <label class="form-label required">Location</label>
            <input type="text" name="location" required maxlength="255"
                   placeholder="e.g. Central Park near the fountain, Main St & 5th Ave..." class="form-input">
        </div>

        <!-- Description -->
        <div class="form-group full">
            <label class="form-label">Description</label>
            <textarea name="description" rows="4" class="form-input"
                      placeholder="Describe the item in detail — color, size, brand, unique marks, what was inside..."></textarea>
            <span class="form-hint">More detail = better chance of recovery.</span>
        </div>

        <!-- Image -->
        <div class="form-group full">
            <label class="form-label">Photo <span class="optional">(optional but recommended)</span></label>
            <div class="upload-zone" id="uploadZone">
                <input type="file" name="item_image" id="imageInput" accept="image/*" class="file-input">
                <div class="upload-placeholder" id="uploadPlaceholder">
                    <div class="upload-icon">📷</div>
                    <div class="upload-text">Drop image here or <span class="upload-link">browse</span></div>
                    <div class="upload-hint">JPG, PNG, WebP up to 5MB</div>
                </div>
                <img id="imagePreview" class="image-preview hidden" src="" alt="Preview">
            </div>
        </div>

        <!-- Divider -->
        <div class="form-divider full">
            <span>Your Contact Info</span>
        </div>

        <!-- Contact Name -->
        <div class="form-group">
            <label class="form-label required">Your Name</label>
            <input type="text" name="contact_name" required maxlength="150"
                   placeholder="Full name" class="form-input">
        </div>

        <!-- Contact Email -->
        <div class="form-group">
            <label class="form-label required">Email</label>
            <input type="email" name="contact_email" required maxlength="150"
                   placeholder="your@email.com" class="form-input">
        </div>

        <!-- Contact Phone -->
        <div class="form-group full">
            <label class="form-label">Phone <span class="optional">(optional)</span></label>
            <input type="tel" name="contact_phone" maxlength="50"
                   placeholder="+1 234 567 8900" class="form-input">
        </div>
    </div>

    <button type="submit" class="submit-btn <?= $formType ?>">
        <span><?= $formType === 'lost' ? '⚑ Report Lost Item' : '✦ Report Found Item' ?></span>
    </button>
</form>
