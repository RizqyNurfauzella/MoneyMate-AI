type BackendHealth = {
  service?: string;
  status?: string;
  dependencies?: Record<string, string | null>;
};

async function getBackendHealth(): Promise<BackendHealth | null> {
  const baseUrl = process.env.BACKEND_INTERNAL_URL ?? "http://backend:8000";

  try {
    const response = await fetch(`${baseUrl}/api/health`, {
      cache: "no-store",
    });

    if (!response.ok) {
      return null;
    }

    return response.json();
  } catch {
    return null;
  }
}

export default async function DashboardPage() {
  const health = await getBackendHealth();
  const isOnline = health?.status === "ok";

  return (
    <main className="min-h-screen bg-cloud">
      <section className="border-b border-ink/10 bg-white">
        <div className="mx-auto flex max-w-6xl items-center justify-between px-6 py-5">
          <div>
            <p className="text-sm font-semibold uppercase tracking-wide text-mint">MoneyMate AI</p>
            <h1 className="text-2xl font-semibold text-ink">Admin Console</h1>
          </div>
          <div className="flex items-center gap-2 rounded-md border border-ink/10 bg-cloud px-3 py-2 text-sm">
            <span className={`h-2.5 w-2.5 rounded-full ${isOnline ? "bg-mint" : "bg-coral"}`} />
            <span>{isOnline ? "Backend online" : "Backend unavailable"}</span>
          </div>
        </div>
      </section>

      <section className="mx-auto grid max-w-6xl gap-4 px-6 py-8 md:grid-cols-3">
        <StatusPanel title="API" value={health?.service ?? "backend"} state={isOnline ? "Healthy" : "Waiting"} />
        <StatusPanel title="Queue" value={health?.dependencies?.queue ?? "redis"} state="Configured" />
        <StatusPanel title="Database" value={health?.dependencies?.database ?? "pgsql"} state="Configured" />
      </section>

      <section className="mx-auto max-w-6xl px-6 pb-10">
        <div className="rounded-md border border-ink/10 bg-white p-5">
          <h2 className="text-lg font-semibold">Service Map</h2>
          <div className="mt-4 grid gap-3 text-sm md:grid-cols-2">
            <ServiceRow name="Laravel API" url={process.env.NEXT_PUBLIC_API_BASE_URL ?? "http://localhost:8000"} />
            <ServiceRow name="AI Engine" url="http://localhost:5001" />
            <ServiceRow name="OCR Engine" url="http://localhost:5002" />
            <ServiceRow name="Dashboard" url="http://localhost:3000" />
          </div>
        </div>
      </section>
    </main>
  );
}

function StatusPanel({ title, value, state }: { title: string; value: string; state: string }) {
  return (
    <div className="rounded-md border border-ink/10 bg-white p-5">
      <p className="text-sm font-medium text-ink/60">{title}</p>
      <p className="mt-2 text-xl font-semibold">{value}</p>
      <p className="mt-1 text-sm text-ink/70">{state}</p>
    </div>
  );
}

function ServiceRow({ name, url }: { name: string; url: string }) {
  return (
    <div className="flex items-center justify-between gap-4 rounded-md bg-cloud px-3 py-2">
      <span className="font-medium">{name}</span>
      <span className="truncate text-ink/70">{url}</span>
    </div>
  );
}
