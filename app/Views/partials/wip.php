<?php /* Annonce « site en construction » : ouverte par modules/wip.js, une fois par visite. */ ?>
<dialog class="wip" data-wip aria-labelledby="wip-title" aria-describedby="wip-text">
    <h2 class="wip__title" id="wip-title"><?= e(t('wip.title')) ?></h2>
    <p id="wip-text"><?= e(t('wip.text')) ?></p>
    <form method="dialog">
        <button class="button" type="submit"><?= e(t('wip.close')) ?></button>
    </form>
</dialog>
