<?php
defined('PATH') or die;

global $AUTH_USER;

// Ключевые переменные из $data:
// period_start_cash, period_end_cash, total_cash_in, total_cash_out
// expected_delta, actual_delta, discrepancy
// payment_methods (массив), shifts, warehouse_name, shift_count, date_from, date_to
?>

<div class="modal fade" id="modalViewPeriod" tabindex="-1" role="dialog" aria-labelledby="periodReportTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content shift-modal">
            <div class="modal-header">
                <h5 class="modal-title" id="periodReportTitle">
                    Движение средств за период — <?= htmlspecialchars($data['warehouse_name'] ?? 'Склад не указан') ?>
                </h5>
                <small class="text-muted ms-3">
                    <?= date('d.m.Y', strtotime($data['date_from'])) ?> — 
                    <?= date('d.m.Y', strtotime($data['date_to'])) ?>
                    (смен: <?= (int)($data['shift_count'] ?? 0) ?>)
                </small>
                <button type="button" class="modal-close close" data-dismiss="modal" aria-label="Закрыть" onclick="closeShiftHistoryModal()">
                    <span aria-hidden="true">×</span>
                </button>
            </div>

            <div class="modal-body">

                <?php if (empty($data['shifts'])): ?>
                    <div class="alert alert-info text-center py-5 my-4">
                        <h5>Смен за выбранный период не найдено</h5>
                        <p class="text-muted">Попробуйте изменить диапазон дат или выбрать другой склад</p>
                    </div>
                <?php else: ?>

                    <!-- Главные итоги периода -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-3 col-sm-6">
                            <div class="card border shadow-sm h-100">
                                <div class="card-body text-center">
                                    <div class="text-muted small mb-1">Остаток на начало периода</div>
                                    <h5 class="mb-0"><?= number_format($data['period_start_cash'], 0, '.', ' ') ?>&nbsp;₴</h5>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="card border shadow-sm h-100 bg-success-subtle">
                                <div class="card-body text-center">
                                    <div class="text-muted small mb-1">Приход за период</div>
                                    <h5 class="mb-0 text-success">+<?= number_format($data['total_cash_in'], 0, '.', ' ') ?>&nbsp;₴</h5>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="card border shadow-sm h-100 bg-danger-subtle">
                                <div class="card-body text-center">
                                    <div class="text-muted small mb-1">Расход за период</div>
                                    <h5 class="mb-0 text-danger">-<?= number_format($data['total_cash_out'], 0, '.', ' ') ?>&nbsp;₴</h5>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="card border shadow-sm h-100 <?= ($data['discrepancy'] ?? 0) >= 0 ? 'bg-success-subtle' : 'bg-danger-subtle' ?>">
                                <div class="card-body text-center">
                                    <div class="text-muted small mb-1">Расхождение (факт - план)</div>
                                    <h5 class="mb-0 <?= ($data['discrepancy'] ?? 0) >= 0 ? 'text-success' : 'text-danger' ?>">
                                        <?= ($data['discrepancy'] ?? 0) >= 0 ? '+' : '' ?>
                                        <?= number_format($data['discrepancy'] ?? 0, 0, '.', ' ') ?>&nbsp;₴
                                    </h5>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Детализация по способам оплаты -->
                    <?php if (!empty($data['payment_methods'])): ?>
                        <h5 class="mt-4 mb-3">По способам оплаты за период</h5>
                        <div class="table-responsive mb-4">
                            <table class="table table-bordered table-sm">
                                <thead class="table-light">
                                    <tr>
                                        <th>Способ оплаты</th>
                                        <th class="text-end">Приход</th>
                                        <th class="text-end">Расход</th>
                                        <th class="text-end">Δ (вклад в кассу)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($data['payment_methods'] as $pm): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($pm['name']) ?></td>
                                        <td class="text-end text-success"><?= number_format($pm['cash_in'], 2, '.', ' ') ?></td>
                                        <td class="text-end text-danger"><?= number_format($pm['cash_out'], 2, '.', ' ') ?></td>
                                        <td class="text-end <?= $pm['delta'] >= 0 ? 'text-success' : 'text-danger' ?>">
                                            <?= $pm['delta'] >= 0 ? '+' : '' ?><?= number_format($pm['delta'], 2, '.', ' ') ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>

                    <!-- Таблица смен (список для контроля) -->
                    <h5 class="mt-4 mb-3">Смены за период</h5>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover table-sm">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Открыта</th>
                                    <th>Закрыта</th>
                                    <th class="text-end">Начало</th>
                                    <th class="text-end">Конец</th>
                                    <th class="text-end">Комментарий</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($data['shifts'] as $shift): ?>
                                <?php
                                $opened  = date('d.m.y H:i', strtotime($shift['created_at']));
                                $closed  = $shift['closed_at'] ? date('d.m.y H:i', strtotime($shift['closed_at'])) : '<span class="text-warning">Открыта</span>';
                                $comment = $shift['end_comment'] ?: $shift['start_comment'] ?: '—';
                                ?>
                                <tr>
                                    <td>
                                        <a href="#" class="text-primary" onclick="showUniversalModal('shifts', <?= (int)$shift['id'] ?>); return false;">
                                            #<?= (int)$shift['id'] ?>
                                        </a>
                                    </td>
                                    <td><?= $opened ?></td>
                                    <td><?= $closed ?></td>
                                    <td class="text-end"><?= number_format($shift['start_cash'], 2, '.', ' ') ?></td>
                                    <td class="text-end"><?= number_format($shift['end_cash'], 2, '.', ' ') ?></td>
                                    <td class="text-muted"><?= htmlspecialchars($comment) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                <?php endif; ?>

            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeShiftHistoryModal()">
                    Закрыть
                </button>
            </div>
        </div>
    </div>
</div>