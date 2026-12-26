<span class="mc-urgency-label" x-show="dossierClassification !== 'medi_facts'" :data-level="reportUrgency().level"
      :aria-label="reportLabel('report_case_urgency','Case urgency (screening)') + ': ' + reportUrgency().label"
      x-text="reportUrgency().label"></span>
