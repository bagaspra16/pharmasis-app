<aside class="mc-urgency-guide" x-show="dossierClassification !== 'medi_facts'">
    <h5 x-text="reportLabel('report_urgency_guide','Urgency guide')"></h5>
    <ul>
        <template x-for="item in reportUrgencyScale()" :key="item.level">
            <li :class="{'mc-current': item.level === reportUrgency().level}" :data-level="item.level"
                :aria-current="item.level === reportUrgency().level ? 'true' : null">
                <span class="mc-urgency-dot" :data-level="item.level" aria-hidden="true"></span>
                <span x-text="item.label"></span>
            </li>
        </template>
    </ul>
    <p class="mc-urgency-scope" x-text="reportLabel('report_urgency_scope','This indicates how quickly to seek care, not a confirmed diagnosis.')"></p>
</aside>
