import Script from "next/script";

const demoBot = process.env.NEXT_PUBLIC_DEMO_BOT_KEY ?? "pk_acme_support_demo";

export default function DemoPage() {
  return (
    <main className="mx-auto max-w-3xl p-8">
      <h1 className="text-3xl font-semibold">Widget test site</h1>
      <p className="mt-3 text-muted-foreground">
        This page loads the embeddable support widget for the seeded Acme Support bot. Ask about shipping, refunds or hours.
      </p>
      <Script src="/widget.js" data-bot={demoBot} strategy="afterInteractive" />
    </main>
  );
}
