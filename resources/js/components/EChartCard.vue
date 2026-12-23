<script setup>
import { use } from 'echarts/core';
import { CanvasRenderer } from 'echarts/renderers';
import { BarChart, LineChart, PieChart } from 'echarts/charts';
import {
    GridComponent,
    LegendComponent,
    TitleComponent,
    TooltipComponent,
} from 'echarts/components';
import VChart from 'vue-echarts';

use([
    CanvasRenderer,
    BarChart,
    LineChart,
    PieChart,
    TitleComponent,
    TooltipComponent,
    LegendComponent,
    GridComponent,
]);

defineProps({
    option: { type: Object, required: true },
    height: { type: String, default: '240px' },
    ariaLabel: { type: String, default: 'Chart' },
});
</script>

<template>
    <div class="echart-wrap" :style="{ height }" :aria-label="ariaLabel" role="img">
        <VChart class="echart-canvas" :option="option" autoresize />
    </div>
</template>

<style scoped>
.echart-wrap {
    width: 100%;
    min-width: 0;
}

.echart-canvas {
    width: 100%;
    height: 100%;
}
</style>
