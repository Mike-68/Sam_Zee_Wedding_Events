<?php
function render_service_card_media(?array $media, string $label): void {
    echo '<div class="service-card__media">';

    if (!$media || empty($media['media_path'])) {
        echo '<div class="service-card__media-empty" role="img" aria-label="' . e($label) . ' media space"><span>Service preview</span></div>';
    } elseif ($media['media_type'] === 'video') {
        echo '<video controls preload="metadata" playsinline aria-label="' . e($label . ' video') . '" src="' . e(media_url($media['media_path'])) . '"></video>';
    } elseif ($media['media_type'] === 'image') {
        echo '<img loading="lazy" src="' . e(media_url($media['media_path'])) . '" alt="' . e($label . ' service preview') . '">';
    } else {
        throw new RuntimeException('The saved service media type is invalid.');
    }

    echo '</div>';
}
