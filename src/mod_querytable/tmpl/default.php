<?php

/**
 * Every heading, value and label is escaped here. Do not print anything raw.
 *
 * @license GPL-2.0-or-later
 *
 * @var string[]             $columns
 * @var array<int, array>    $rows
 * @var string|null          $message     Shown instead of the table
 * @var int                  $pageLength
 * @var bool                 $search
 * @var array<string,string> $labels
 */

\defined('_JEXEC') or die;

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<?php if ($message !== null) : ?>
<div class="querytable-message"><?php echo $escape($message); ?></div>
<?php else : ?>
<div class="querytable" data-page-length="<?php echo (int) $pageLength; ?>" data-search="<?php echo $search ? '1' : '0'; ?>" data-labels="<?php echo $escape(json_encode($labels)); ?>">
    <table class="querytable-table">
        <thead>
            <tr>
<?php foreach ($columns as $column) : ?>
                <th scope="col"><?php echo $escape($column); ?></th>
<?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
<?php foreach ($rows as $row) : ?>
            <tr><?php foreach ($row as $value) : ?><td><?php echo $escape($value); ?></td><?php endforeach; ?></tr>
<?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
