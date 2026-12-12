<script>
    (() => {
        const values = @json($state);
        values['cmi.core.student_id'] = @json((string) $user->id);
        values['cmi.core.student_name'] = @json($user->name);
        values['cmi.core.lesson_status'] ||= 'incomplete';
        let initialized = false;
        const commit = () => {
            parent.postMessage({
                type: 'futuregenius-scorm',
                status: values['cmi.core.lesson_status'],
                state: values
            }, '*');
            return 'true';
        };
        window.API = {
            LMSInitialize: () => {
                initialized = true;
                return 'true';
            },
            LMSGetValue: key => values[key] || '',
            LMSSetValue: (key, value) => {
                if (!initialized || key === 'cmi.core.student_id' || key === 'cmi.core.student_name')
                    return 'false';
                values[key] = String(value);
                return 'true';
            },
            LMSCommit: commit,
            LMSFinish: () => {
                commit();
                initialized = false;
                return 'true';
            },
            LMSGetLastError: () => '0',
            LMSGetErrorString: () => '',
            LMSGetDiagnostic: () => ''
        };
    })();
</script>
