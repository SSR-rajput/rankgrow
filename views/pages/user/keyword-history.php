<section class="rg-section pt-2">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div>
                <h1 class="rg-section-title mb-1">Keyword History</h1>
                <p class="rg-muted mb-0">
                    <strong><?= e($keyword['keyword']) ?></strong>
                    · <?= e($keyword['website_name']) ?>
                    · <?= e(ucfirst($keyword['device'])) ?>
                    <?= !empty($keyword['country']) ? '· ' . e($keyword['country']) : '' ?>
                    <?php if (!empty($keyword['last_checked_at'])): ?>
                        · Last checked <?= e(date('d M Y, h:i A', strtotime($keyword['last_checked_at']))) ?>
                    <?php endif; ?>
                </p>
            </div>
            <a class="btn btn-rg-outline" href="/user/keywords">
                <i class="bi bi-graph-up me-1"></i>Back to Keywords
            </a>
        </div>

        <p class="rg-muted small">
            Daily clicks, impressions, CTR and <strong>Search Console average
            position</strong> for this query. Average position is reported exactly
            as Google Search Console defines it — it is not a live search-result
            rank. Lower average position is better (position 1 is the top result).
        </p>

        <?php if (!$history): ?>
            <div class="rg-card">
                <div class="rg-empty">
                    <i class="bi bi-graph-up"></i>
                    No Search Console data for this keyword yet.
                    <?php if (!$googleConfigured): ?>
                        Google Search Console is not configured on this server yet.
                    <?php elseif (!$searchConsoleConnected): ?>
                        <a href="/user/search-console">Connect Search Console</a>,
                        map your verified property, then sync.
                    <?php else: ?>
                        Use <strong>Sync Search Console Data</strong> on the
                        <a href="/user/keywords">Keyword Tracking</a> page. If the query
                        has no impressions in Search Console, no rows will appear.
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <?php
            // Inline SVG chart of average position (inverted axis: top = best).
            $points = [];
            foreach ($chartRows as $row) {
                if ($row['average_position'] !== null) {
                    $points[] = $row;
                }
            }
            ?>
            <?php if (count($points) >= 2): ?>
                <?php
                $width = 720;
                $height = 220;
                $pad = 36;
                $positions = array_map(
                    static fn (array $r): float => (float) $r['average_position'],
                    $points
                );
                $minPos = max(1.0, floor(min($positions)));
                $maxPos = ceil(max($positions));
                if ($maxPos <= $minPos) {
                    $maxPos = $minPos + 1;
                }
                $coords = [];
                $count = count($points);
                foreach ($points as $i => $row) {
                    $x = $pad + ($width - 2 * $pad) * ($count === 1 ? 0.5 : $i / ($count - 1));
                    $y = $pad + ($height - 2 * $pad)
                        * (((float) $row['average_position'] - $minPos) / ($maxPos - $minPos));
                    $coords[] = [round($x, 1), round($y, 1), $row];
                }
                $polyline = implode(' ', array_map(
                    static fn (array $c): string => $c[0] . ',' . $c[1],
                    $coords
                ));
                ?>
                <div class="rg-card mb-4">
                    <h2 class="h5">Search Console Average Position Trend</h2>
                    <svg viewBox="0 0 <?= $width ?> <?= $height ?>" class="w-100"
                         role="img" aria-label="Average position trend chart">
                        <line x1="<?= $pad ?>" y1="<?= $pad ?>" x2="<?= $pad ?>"
                              y2="<?= $height - $pad ?>" stroke="currentColor" opacity="0.25"/>
                        <line x1="<?= $pad ?>" y1="<?= $height - $pad ?>"
                              x2="<?= $width - $pad ?>" y2="<?= $height - $pad ?>"
                              stroke="currentColor" opacity="0.25"/>
                        <text x="4" y="<?= $pad + 4 ?>" fill="currentColor" font-size="12">
                            <?= e(number_format($minPos, 0)) ?>
                        </text>
                        <text x="4" y="<?= $height - $pad ?>" fill="currentColor" font-size="12">
                            <?= e(number_format($maxPos, 0)) ?>
                        </text>
                        <polyline points="<?= e($polyline) ?>" fill="none"
                                  stroke="#38bdf8" stroke-width="2.5"/>
                        <?php foreach ($coords as [$cx, $cy, $row]): ?>
                            <circle cx="<?= e((string) $cx) ?>" cy="<?= e((string) $cy) ?>"
                                    r="3.5" fill="#38bdf8">
                                <title><?= e(date('d M Y', strtotime($row['checked_on']))) ?>:
                                    average position <?= e(number_format((float) $row['average_position'], 1)) ?></title>
                            </circle>
                        <?php endforeach; ?>
                        <text x="<?= $pad ?>" y="<?= $height - 8 ?>" fill="currentColor" font-size="12">
                            <?= e(date('d M Y', strtotime($points[0]['checked_on']))) ?>
                        </text>
                        <text x="<?= $width - $pad ?>" y="<?= $height - 8 ?>" fill="currentColor"
                              font-size="12" text-anchor="end">
                            <?= e(date('d M Y', strtotime($points[$count - 1]['checked_on']))) ?>
                        </text>
                    </svg>
                    <p class="rg-muted small mb-0">
                        Position 1 is the top of Google results, so a line moving up is improving.
                    </p>
                </div>
            <?php endif; ?>

            <div class="rg-card">
                <h2 class="h5">Daily Records</h2>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Average Position</th>
                                <th>Change</th>
                                <th>Clicks</th>
                                <th>Impressions</th>
                                <th>CTR</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($history as $index => $row): ?>
                                <?php
                                $previous = $history[$index + 1] ?? null;
                                $change = null;
                                if ($previous !== null
                                    && $row['average_position'] !== null
                                    && $previous['average_position'] !== null) {
                                    $change = (float) $previous['average_position']
                                        - (float) $row['average_position'];
                                }
                                ?>
                                <tr>
                                    <td><?= e(date('d M Y', strtotime($row['checked_on']))) ?></td>
                                    <td><?= $row['average_position'] !== null
                                        ? e(number_format((float) $row['average_position'], 1)) : '—' ?></td>
                                    <td>
                                        <?php if ($change === null || abs($change) < 0.05): ?>
                                            <span class="rg-muted">—</span>
                                        <?php elseif ($change > 0): ?>
                                            <span class="text-success">▲ <?= e(number_format($change, 1)) ?></span>
                                        <?php else: ?>
                                            <span class="text-danger">▼ <?= e(number_format(abs($change), 1)) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= number_format((int) $row['clicks']) ?></td>
                                    <td><?= number_format((int) $row['impressions']) ?></td>
                                    <td><?= e(number_format((float) $row['ctr'] * 100, 1)) ?>%</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
