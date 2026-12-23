import { AnalyticsPage } from "@/features/analytics/analytics";

export default async function Page({ params }: { params: Promise<{ org: string }> }) {
  const { org } = await params;
  return <AnalyticsPage org={decodeURIComponent(org)} />;
}
