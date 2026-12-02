document.querySelectorAll('[data-auth-wizard]').forEach((form) => {
    const steps = Array.from(form.querySelectorAll('[data-auth-step]'));
    const indicators = Array.from(form.querySelectorAll('[data-auth-step-indicator]'));
    const backButton = form.querySelector('[data-auth-step-back]');
    const nextButton = form.querySelector('[data-auth-step-next]');
    const submitButton = form.querySelector('[data-auth-step-submit]');
    const status = form.querySelector('[name="student_status"]');
    const previousSchoolBox = form.querySelector('#prev_school_box');
    const previousSchoolInput = form.querySelector('#previous_school');
    let activeStep = 0;

    const updatePreviousSchool = () => {
        if (!status || !previousSchoolBox || !previousSchoolInput) return;

        const required = status.value !== '' && status.value !== 'Freshman';
        previousSchoolBox.hidden = !required;
        previousSchoolInput.required = required;
    };

    const showStep = (index) => {
        activeStep = index;

        steps.forEach((step, stepIndex) => {
            step.hidden = stepIndex !== activeStep;
        });

        indicators.forEach((indicator, stepIndex) => {
            if (stepIndex === activeStep) {
                indicator.setAttribute('aria-current', 'step');
            } else {
                indicator.removeAttribute('aria-current');
            }

            indicator.classList.toggle('is-complete', stepIndex < activeStep);
        });

        backButton.hidden = activeStep === 0;
        nextButton.hidden = activeStep === steps.length - 1;
        submitButton.hidden = activeStep !== steps.length - 1;
    };

    const validateActiveStep = () => {
        const fields = steps[activeStep].querySelectorAll('input, select, textarea');

        for (const field of fields) {
            if (!field.checkValidity()) {
                field.reportValidity();
                return false;
            }
        }

        return true;
    };

    nextButton.addEventListener('click', () => {
        if (validateActiveStep()) showStep(activeStep + 1);
    });

    backButton.addEventListener('click', () => {
        showStep(Math.max(0, activeStep - 1));
    });

    if (status) status.addEventListener('change', updatePreviousSchool);

    form.addEventListener('submit', (event) => {
        if (activeStep !== steps.length - 1 || !validateActiveStep()) {
            event.preventDefault();
        }
    });

    updatePreviousSchool();
    showStep(0);
});
