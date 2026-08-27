import { createApp, ref, computed } from 'vue';
import { CdxCard, CdxSearchInput, CdxField } from '@wikimedia/codex';

const config = window.__NPP_CONFIG__;

const App = {
    components: {
        CdxCard,
        CdxSearchInput,
        CdxField
    },
    setup() {
        const charts = config.charts;
        const baseUrl = config.baseUrl;
        const iconBase = config.iconBase;
        const query = ref('');

        const filteredCharts = computed(() => {
            const needle = query.value.trim().toLowerCase();
            if (needle === '') {
                return charts;
            }
            return charts.filter((chart) => {
                const haystack = `${chart.label} ${chart.description} ${chart.type}`.toLowerCase();
                return haystack.includes(needle);
            });
        });

        function chartUrl(chart) {
            return `${baseUrl}/chart.php?type=${encodeURIComponent(chart.type)}`;
        }

        function dataUrl(chart) {
            return `${baseUrl}/data.php?type=${encodeURIComponent(chart.type)}`;
        }

        function iconUrl(chart) {
            return `${iconBase}/${chart.icon}.svg`;
        }

        return {
            charts,
            query,
            filteredCharts,
            chartUrl,
            dataUrl,
            iconUrl
        };
    },
    template: `
        <main class="npp-page">
            <header class="npp-hero">
                <h1>NPP Tech charts</h1>
            </header>

            <cdx-field class="npp-search-field">
                <template #label>Search charts</template>
                <cdx-search-input
                    v-model="query"
                    placeholder="Filter by name or description"
                    clearable
                ></cdx-search-input>
            </cdx-field>

            <p class="npp-count">{{ filteredCharts.length }} of {{ charts.length }} charts</p>

            <ul class="npp-grid">
                <li v-for="chart in filteredCharts" :key="chart.type" class="npp-grid-item">
                    <cdx-card class="npp-card">
                        <template #title>
                            <span class="npp-badge">
                                <img :src="iconUrl(chart)" alt="" width="20" height="20">
                            </span>
                            {{ chart.label }}
                        </template>
                        <template #description>{{ chart.description }}</template>
                        <template #supporting-text>
                            <span class="npp-type">{{ chart.type }}</span>
                            <span class="npp-card-links">
                                <a class="npp-data-link" :href="dataUrl(chart)">View data</a>
                                <a class="npp-chart-link" :href="chartUrl(chart)">Open chart →</a>
                            </span>
                        </template>
                    </cdx-card>
                </li>
            </ul>

            <p v-if="filteredCharts.length === 0" class="npp-empty">No charts match "{{ query }}".</p>

            <footer class="npp-footer">
                <span>CC0</span>
                <span>·</span>
                <span>
                    Powered by
                    <a href="https://wikitech.wikimedia.org/wiki/Portal:Toolforge" target="_blank" rel="noopener noreferrer">Toolforge</a>
                </span>
            </footer>
        </main>
    `
};

createApp(App).mount('#app');