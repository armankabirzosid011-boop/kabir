import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { medicalCalculators } from "@/lib/medicalCalculatorCatalog";
import { Calculator, HeartPulse, MoveRight, Stethoscope } from "lucide-react";

const featuredIds = [
	"bmi-healthy-weight",
	"blood-pressure",
	"hba1c-eag",
	"bsa",
];
const icons = [HeartPulse, HeartPulse, Stethoscope, Calculator];

export default function MedicalCalculators() {
	const featuredCalculators = featuredIds
		.map((id) => medicalCalculators.find((calculator) => calculator.id === id))
		.filter((calculator) => calculator !== undefined);

	return (
		<section
			id="health-tools"
			className="bg-muted/30 px-4 py-16 sm:px-6"
			data-ocid="medical_calculators.section"
		>
			<div className="mx-auto max-w-6xl">
				<div className="mb-7 flex flex-wrap items-end justify-between gap-4">
					<div>
						<div className="mb-2 flex items-center gap-3">
							<div className="flex size-10 items-center justify-center rounded-xl bg-primary/10 text-primary">
								<Calculator className="size-5" aria-hidden="true" />
							</div>
							<h2 className="font-display text-2xl font-bold text-foreground sm:text-3xl">
								Health Tools
							</h2>
						</div>
						<p className="max-w-2xl text-sm text-muted-foreground">
							Explore commonly used health and clinical calculators. Results are
							educational estimates, not a diagnosis.
						</p>
					</div>
					<Button asChild variant="outline" className="gap-2">
						<a href="/MedicalCalculators">
							Explore All Medical Calculators
							<MoveRight className="size-4" aria-hidden="true" />
						</a>
					</Button>
				</div>

				<div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
					{featuredCalculators.map((calculator, index) => {
						if (!calculator) return null;
						const Icon = icons[index];
						return (
							<Card key={calculator.id} className="h-full">
								<CardHeader className="pb-3">
									<div className="mb-1 flex items-center justify-between gap-2">
										<Icon className="size-5 text-primary" aria-hidden="true" />
										<Badge variant="outline">{calculator.category}</Badge>
									</div>
									<CardTitle className="text-base">
										{calculator.title}
									</CardTitle>
								</CardHeader>
								<CardContent>
									<p className="text-sm leading-5 text-muted-foreground">
										{calculator.description}
									</p>
								</CardContent>
							</Card>
						);
					})}
				</div>

				<div className="mt-5 text-center sm:hidden">
					<a
						href="/MedicalCalculators"
						className="text-sm font-semibold text-primary underline-offset-4 hover:underline"
					>
						Explore All Medical Calculators
					</a>
				</div>
			</div>
		</section>
	);
}
