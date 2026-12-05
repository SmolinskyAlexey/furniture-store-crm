<?php
defined('PATH') or die;

global $AUTH_USER;

// Ключевые переменные из $data:
// total_cash_in, total_cash_out, net_delta, payment_methods, movements, movement_count, date, warehouse_name
?>

<div class="card border shadow-sm mb-4">
    <div class="card-header bg-light d-flex justify-content-between align-items-center">
        <h5 class="mb-0">
            Движение средств — <?= htmlspecialchars($data['warehouse_name'] ?? 'Склад не указан') ?>
        </h5>
        <small class="text-muted">
            <?= date('d.m.Y', strtotime($data['date'] ?? 'now')) ?> - <?= date('d.m.Y', strtotime($data['date_to'] ?? 'now')) ?>
            (движений: <?= (int)($data['movement_count'] ?? 0) ?>)
        </small>
        <!-- Главные итоги за период -->
        <div class="row g-3 mb-4 three-columns" style="width: 100%">
            <div class="col-md-4 col-sm-6">
                <div class="card border shadow-sm h-100 bg-success-subtle">
                    <div class="card-body text-center">
                        <div class="text-muted small mb-1">Приход</div>
                        <h5 class="mb-0 text-success"><?= ($data['total_cash_in'] ?? 0) > 0 ? '+' : '' ?><?= number_format($data['total_cash_in'] ?? 0, 0, ',', ' ') ?> ₴</h5>
                    </div>
                </div>
            </div>
            <div class="col-md-4 col-sm-6">
                <div class="card border shadow-sm h-100 bg-danger-subtle">
                    <div class="card-body text-center">
                        <div class="text-muted small mb-1">Расход</div>
                        <h5 class="mb-0 text-danger"><?= ($data['total_cash_out'] ?? 0) > 0 ? '−' : '' ?><?= number_format($data['total_cash_out'] ?? 0, 0, ',', ' ') ?> ₴</h5>
                    </div>
                </div>
            </div>
            <!-- <div class="col-md-4 col-sm-6">
                <div class="card border shadow-sm h-100 <?= ($data['net_delta'] ?? 0) >= 0 ? 'bg-success-subtle' : 'bg-danger-subtle' ?>">
                    <div class="card-body text-center">
                        <div class="text-muted small mb-1">Итого (приход − расход)</div>
                        <h5 class="mb-0 <?= ($data['net_delta'] ?? 0) >= 0 ? 'text-success' : 'text-danger' ?>">
                            <?= ($data['net_delta'] ?? 0) >= 0 ? '+' : '' ?>
                            <?= number_format($data['net_delta'] ?? 0, 0, '.', ' ') ?>&nbsp;₴
                        </h5>
                    </div>
                </div>
            </div> -->
        </div>
    </div>

    <div class="card-body">

        <?php if (empty($data['movements'])): ?>
            <div class="alert alert-info text-center py-5 my-4">
                <h5>Движений средств за период не найдено</h5>
                <p class="text-muted">На период пока нет операций по кассе</p>
            </div>
        <?php else: ?>

            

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
                                <!-- <th class="text-end">Δ</th> -->
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($data['payment_methods'] as $pm): ?>
                            <tr>
                                <td><?= htmlspecialchars($pm['name']) ?></td>
                                <td class="text-end text-success"><?= number_format($pm['cash_in'], 0, '.', ' ') ?></td>
                                <td class="text-end text-danger"><?= number_format($pm['cash_out'], 0, '.', ' ') ?></td>
                                <!-- <td class="text-end <?= $pm['delta'] >= 0 ? 'text-success' : 'text-danger' ?>">
                                    <?= $pm['delta'] >= 0 ? '+' : '' ?><?= number_format($pm['delta'], 0, '.', ' ') ?>
                                </td> -->
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

            <!-- Таблица движений -->
            <h5 class="mt-4 mb-3">Все движения за период</h5>
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm">
                    <thead class="table-light">
                        <tr>
                            <th>Время</th>
                            <!-- <th>Смена</th> -->
                            <th><?= \System\Lang::getText('source_document') ?></th>
                            <th>Тип</th>
                            <th class="text-end">Сумма</th>
                            <th>Способ оплаты</th>
                            <th>Комментарий</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php 
                    $mov_types = [
                        'prepay'    => 'Предоплата',
                        'postpay'   => 'Постоплата',
                        'prepay_2'  => 'Предоплата 2',
                        'other'     => 'Інше',
                    ];
                    foreach ($data['movements'] as $m): 
                        $time       = date('d.m.Y H:i', strtotime($m['created_at']));
                        $dir_class  = $m['direction'] === 'cash_in' ? 'text-success' : 'text-danger';
                        $sign       = $m['direction'] === 'cash_in' ? '+' : '-';
                        $amount_fmt = number_format($m['amount'], 0, '.', ' ');
                        
                        $pm_id   = (int)$m['payment_method'];
                        $pm_name = \Models\PaymentMethods::getNameById($pm_id) ?: ($pm_id ? "ID $pm_id" : '—');
                        
                        $mov_type_name = $mov_types[$m['mov_type']] ?? $m['mov_type'];
                        
                        $order_link = \Helpers\Common::getSourceDocumentLink('order', $m['order_id'] ?? 0);
                        
                        $shift_link = '<a href="#" class="text-primary" onclick="showUniversalModal(\'shifts\', ' . (int)$m['shift_id'] . '); return false;">#' . (int)$m['shift_id'] . '</a>';
                    ?>
                        <tr>
                            <td><?= $time ?></td>
                            <!-- <td><?= $shift_link ?></td> -->
                            <td><?= $order_link ?></td>
                            <td><?= htmlspecialchars($mov_type_name) ?></td>
                            <td class="text-end <?= $dir_class ?>"><?= $sign ?><?= $amount_fmt ?>&nbsp;₴</td>
                            <td><?= htmlspecialchars($pm_name) ?></td>
                            <td class="text-muted"><?= htmlspecialchars($m['comment'] ?: '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>

    </div>
</div>
