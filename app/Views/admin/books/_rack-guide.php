<?php if (!empty($shelfRacks)): ?>
    <section class="panel shelf-rack-guide" aria-labelledby="shelf-rack-guide-title">
        <div class="panel-head"><h2 id="shelf-rack-guide-title">Sistem lokasi rak Aksara Maca</h2></div>
        <ul class="shelf-rack-guide__list">
            <?php foreach ($shelfRacks as $rack): ?>
                <li class="shelf-rack-guide__item">
                    <span class="shelf-rack-guide__code"><?= e($rack['label']) ?></span>
                    <div>
                        <strong><?= e($rack['location']) ?> — <?= e($rack['category']) ?></strong>
                        <p><?= e($rack['description']) ?></p>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>
