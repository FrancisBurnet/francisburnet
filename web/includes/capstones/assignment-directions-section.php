<?php if ($assignmentDirections !== null): ?>
<section id="assignment-directions" class="content-card p-4 p-lg-5 mb-4" tabindex="-1" aria-labelledby="assignment-directions-heading">
    <h2 id="assignment-directions-heading" class="section-title">Assignment Directions</h2>
    <p><?php echo htmlspecialchars($assignmentDirections['goal'], ENT_QUOTES, 'UTF-8'); ?></p>
    <h3 class="h5">Dataset fields</h3>
    <dl class="text-break">
        <?php foreach ($assignmentDirections['fields'] as $fieldLabel => $fieldDescription): ?>
            <dt><?php echo htmlspecialchars($fieldLabel, ENT_QUOTES, 'UTF-8'); ?></dt>
            <dd class="mb-2"><?php echo htmlspecialchars($fieldDescription, ENT_QUOTES, 'UTF-8'); ?></dd>
        <?php endforeach; ?>
    </dl>
    <h3 class="h5">Tasks</h3>
    <ol>
        <?php foreach ($assignmentDirections['steps'] as $step): ?>
            <li class="mb-2"><?php echo htmlspecialchars($step, ENT_QUOTES, 'UTF-8'); ?></li>
        <?php endforeach; ?>
    </ol>
    <?php if ($hasOutlinePdf): ?>
        <p class="mb-0"><a href="#project-directions">Original assignment PDF</a></p>
    <?php endif; ?>
</section>
<?php endif; ?>
