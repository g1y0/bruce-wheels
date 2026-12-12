<?php

$specs = [
    'Make'         => $vehicle['make'],
    'Model'        => $vehicle['model'],
    'Variant'      => $vehicle['variant'],
    'Body type'    => $vehicle['body_type'],
    'Year'         => $vehicle['year'],
    'Condition'    => ucfirst($vehicle['vehicle_condition']),
    'Color'        => $vehicle['color'],
    'Mileage'      => number_format($vehicle['mileage_km']) . ' km',
    'Engine'       => $vehicle['engine'],
    'Transmission' => $vehicle['transmission'],
    'Fuel type'    => $vehicle['fuel_type'],
    'Seats'        => $vehicle['seats'],
    'VIN'          => $vehicle['vin'],
];
?>
<table class="table table-sm align-middle">
    <tbody>
        <?php foreach ($specs as $label => $value): ?>
            <tr>
                <th scope="row" class="text-dim fw-normal w-50"><?= e($label) ?></th>
                <td><?= e($value) ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>