<x-app-shell title="Dashboard">
    <div class="workspace-dashboard">
        <header class="app-page-heading">
            <h1>ITPath Dashboard</h1>
            <p>Welcome, {{ auth()->user()->name }}. Keep exploring where your interests could take you.</p>
        </header>

        @if (session('status'))
            <p role="status" class="app-alert app-alert-success">{{ session('status') }}</p>
        @endif

        <livewire:dashboard-results />

        <div class="app-dashboard-actions">
            <section class="dashboard-panel app-action-card">
                <div class="app-action-icon" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M8 4H6a2 2 0 0 0-2 2v14h16V6a2 2 0 0 0-2-2h-2M8 3h8v4H8zM8 12h8M8 16h5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <p class="app-eyebrow">CONNECT THE DOTS</p>
                <h2><x-explanation text="An interest assessment covering six RIASEC areas.">RIASEC Career Assessment</x-explanation></h2>
                <p>Complete the assessment to discover IT careers that match vocational interests.</p>
                <form method="POST" action="{{ route('assessment.start') }}">
                    @csrf
                    <button type="submit" class="dashboard-button" title="Begin a new assessment. Completed results are saved in Assessment history.">Start Assessment <span aria-hidden="true">↗</span></button>
                </form>
            </section>
            <section class="dashboard-panel app-action-card app-action-card-plum">
                <div class="app-action-icon" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M8 10h8m-8 4h5M5 4h14a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H9l-6 3V6a2 2 0 0 1 2-2Z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <p class="app-eyebrow">LET CURIOSITY LEAD</p>
                <h2><x-explanation text="Ask about career paths, saved results, or anything in More Information.">ITPath Chatbot</x-explanation></h2>
                <p>Explore career paths and ask questions about assessment results.</p>
                <a href="{{ route('chatbot') }}" class="dashboard-button app-button-secondary" title="Chat with ITPath using the latest saved assessment and More Information content.">Open chatbot <span aria-hidden="true">↗</span></a>
            </section>
        </div>
    </div>
</x-app-shell>
