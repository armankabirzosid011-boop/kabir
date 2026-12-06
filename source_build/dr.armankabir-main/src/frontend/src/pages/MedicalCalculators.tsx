import { Alert, AlertDescription, AlertTitle } from "@/components/ui/alert";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import {
	Card,
	CardContent,
	CardDescription,
	CardHeader,
} from "@/components/ui/card";
import {
	Dialog,
	DialogContent,
	DialogDescription,
	DialogFooter,
	DialogHeader,
	DialogTitle,
} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { useLanguage } from "@/i18n/LanguageProvider";
import {
	type CalculatorCategory,
	type MedicalCalculator,
	medicalCalculators,
	validateCalculatorInputs,
} from "@/lib/medicalCalculatorCatalog";
import {
	AlertTriangle,
	Calculator,
	ExternalLink,
	FlaskConical,
	HeartPulse,
	Search,
	Sparkles,
	Stethoscope,
} from "lucide-react";
import { useMemo, useState } from "react";

const categories = [
	"All Calculators",
	"Patient Calculators",
	"Clinical Calculators",
	"Additional Health Tools",
	"Coming Soon",
] as const;
type CategoryFilter = (typeof categories)[number];

const categoryIcons: Record<CalculatorCategory, typeof Calculator> = {
	"Patient Calculators": HeartPulse,
	"Clinical Calculators": Stethoscope,
	"Additional Health Tools": FlaskConical,
	"Coming Soon": Sparkles,
};

function categoryColor(category: CalculatorCategory) {
	if (category === "Clinical Calculators") {
		return "border-amber-200 bg-amber-50 text-amber-800";
	}
	if (category === "Coming Soon") {
		return "border-muted bg-muted text-muted-foreground";
	}
	return "border-primary/20 bg-primary/5 text-primary";
}

function formatReviewedDate(value: string, language: string) {
	return new Date(`${value}T00:00:00Z`).toLocaleDateString(
		language === "bn" ? "bn-BD" : "en",
		{ year: "numeric", month: "short", day: "numeric", timeZone: "UTC" },
	);
}

export default function MedicalCalculatorsPage() {
	const { language } = useLanguage();
	const [query, setQuery] = useState("");
	const [category, setCategory] = useState<CategoryFilter>("All Calculators");
	const [selectedId, setSelectedId] = useState<string | null>(null);
	const [values, setValues] = useState<Record<string, string>>({});
	const [calculationError, setCalculationError] = useState<string | null>(null);
	const [result, setResult] = useState<ReturnType<
		NonNullable<MedicalCalculator["calculate"]>
	> | null>(null);

	const selected = medicalCalculators.find(
		(calculator) => calculator.id === selectedId,
	);
	const visibleCalculators = useMemo(() => {
		const normalizedQuery = query.trim().toLocaleLowerCase();
		return medicalCalculators.filter((calculator) => {
			const matchesCategory =
				category === "All Calculators" || calculator.category === category;
			const searchText = [
				calculator.title,
				calculator.description,
				calculator.formula,
				calculator.category,
			]
				.join(" ")
				.toLocaleLowerCase();
			return (
				matchesCategory &&
				(!normalizedQuery || searchText.includes(normalizedQuery))
			);
		});
	}, [category, query]);

	const closeCalculator = (open: boolean) => {
		if (open) return;
		setSelectedId(null);
		setValues({});
		setCalculationError(null);
		setResult(null);
	};

	const updateValue = (key: string, value: string) => {
		setValues((current) => ({ ...current, [key]: value }));
		setCalculationError(null);
		setResult(null);
	};

	const calculate = () => {
		if (!selected?.calculate) return;
		const validationMessage = validateCalculatorInputs(selected, values);
		if (validationMessage) {
			setCalculationError(validationMessage);
			setResult(null);
			return;
		}
		try {
			setResult(selected.calculate(values));
			setCalculationError(null);
		} catch (error) {
			if (error instanceof RangeError) {
				setCalculationError(error.message);
				setResult(null);
				return;
			}
			throw error;
		}
	};

	const today = new Date().toISOString().slice(0, 10);

	return (
		<main className="min-h-full bg-background px-4 py-8 sm:px-6 sm:py-10">
			<div className="mx-auto max-w-7xl space-y-6">
				<header className="space-y-3">
					<div className="flex items-center gap-3">
						<div className="flex size-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
							<Calculator className="size-5" aria-hidden="true" />
						</div>
						<div>
							<p className="text-sm font-medium text-primary">Health Tools</p>
							<h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
								Medical Calculators
							</h1>
						</div>
					</div>
					<p className="max-w-3xl text-sm leading-6 text-muted-foreground">
						Educational estimates only. Confirm all results with a qualified
						healthcare professional and the relevant local guidance.
					</p>
				</header>

				<Alert>
					<AlertTriangle aria-hidden="true" />
					<AlertTitle>Important clinical notice</AlertTitle>
					<AlertDescription>
						Clinical calculators require clinician review and must not be used
						alone to diagnose, triage, or determine treatment. Calculations run
						in this browser; entered values are not saved.
					</AlertDescription>
				</Alert>

				<section
					aria-label="Search and filter medical calculators"
					className="space-y-3"
				>
					<Label className="sr-only" htmlFor="calculator-search">
						Search calculator
					</Label>
					<div className="relative max-w-xl">
						<Search
							className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
							aria-hidden="true"
						/>
						<Input
							id="calculator-search"
							type="search"
							value={query}
							onChange={(event) => setQuery(event.target.value)}
							placeholder="Search calculators"
							className="pl-9"
						/>
					</div>
					<fieldset className="flex gap-2 overflow-x-auto pb-1">
						<legend className="sr-only">Calculator categories</legend>
						{categories.map((item) => (
							<Button
								key={item}
								type="button"
								size="sm"
								variant={category === item ? "default" : "outline"}
								onClick={() => setCategory(item)}
								aria-pressed={category === item}
								className="shrink-0"
							>
								{item}
							</Button>
						))}
					</fieldset>
				</section>

				<p className="text-sm text-muted-foreground" aria-live="polite">
					{visibleCalculators.length} calculators
				</p>

				{visibleCalculators.length > 0 ? (
					<section
						aria-label="Medical calculator directory"
						className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3"
					>
						{visibleCalculators.map((calculator) => {
							const Icon = categoryIcons[calculator.category];
							return (
								<Card key={calculator.id} className="flex min-w-0 flex-col">
									<CardHeader className="space-y-3">
										<div className="flex items-start justify-between gap-3">
											<div className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
												<Icon className="size-5" aria-hidden="true" />
											</div>
											<Badge
												variant="outline"
												className={categoryColor(calculator.category)}
											>
												{calculator.category}
											</Badge>
										</div>
										<div className="space-y-1">
											<h2 className="text-lg font-semibold leading-none">
												{calculator.title}
											</h2>
											<CardDescription className="leading-5">
												{calculator.description}
											</CardDescription>
										</div>
									</CardHeader>
									<CardContent className="mt-auto">
										<Button
											type="button"
											className="w-full"
											variant={calculator.planned ? "outline" : "default"}
											disabled={calculator.planned}
											onClick={() => setSelectedId(calculator.id)}
										>
											{calculator.planned ? "Coming soon" : "Open calculator"}
										</Button>
									</CardContent>
								</Card>
							);
						})}
					</section>
				) : (
					<Card>
						<CardContent className="py-10 text-center text-sm text-muted-foreground">
							No calculators match your search.
						</CardContent>
					</Card>
				)}
			</div>

			<Dialog open={Boolean(selected)} onOpenChange={closeCalculator}>
				{selected && (
					<DialogContent className="max-h-[90vh] max-w-2xl overflow-y-auto">
						<DialogHeader className="pr-6">
							<div className="flex items-center gap-2">
								<Badge
									variant="outline"
									className={categoryColor(selected.category)}
								>
									{selected.category}
								</Badge>
							</div>
							<DialogTitle>{selected.title}</DialogTitle>
							<DialogDescription>{selected.description}</DialogDescription>
						</DialogHeader>

						<div className="space-y-4">
							<div className="rounded-lg border bg-muted/40 p-3">
								<p className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
									Formula
								</p>
								<p className="mt-1 break-words text-sm">{selected.formula}</p>
								<p className="mt-1 text-xs text-muted-foreground">
									Formula version: {selected.formulaVersion}
								</p>
							</div>

							<div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
								{selected.fields.map((field) => {
									const inputId = `${selected.id}-${field.key}`;
									return (
										<div key={field.key} className="space-y-1.5">
											<Label htmlFor={inputId}>
												{field.label}
												{field.unit && (
													<span className="ml-1 font-normal text-muted-foreground">
														({field.unit})
													</span>
												)}
											</Label>
											{field.type === "select" ? (
												<select
													id={inputId}
													value={values[field.key] ?? ""}
													onChange={(event) =>
														updateValue(field.key, event.target.value)
													}
													className="h-10 w-full rounded-md border border-input bg-background px-3 text-sm"
												>
													<option value="">Select</option>
													{field.options?.map((option) => (
														<option key={option.value} value={option.value}>
															{option.label}
														</option>
													))}
												</select>
											) : (
												<Input
													id={inputId}
													type={field.type}
													inputMode={
														field.type === "number" ? "decimal" : undefined
													}
													min={field.min}
													max={field.type === "date" ? today : field.max}
													step={field.step}
													value={values[field.key] ?? ""}
													onChange={(event) =>
														updateValue(field.key, event.target.value)
													}
												/>
											)}
										</div>
									);
								})}
							</div>

							{calculationError && (
								<Alert variant="destructive">
									<AlertTriangle aria-hidden="true" />
									<AlertTitle>Check the entered values</AlertTitle>
									<AlertDescription>{calculationError}</AlertDescription>
								</Alert>
							)}

							{result && (
								<section
									className="space-y-2 rounded-lg border border-primary/20 bg-primary/5 p-4"
									aria-live="polite"
									aria-label="Calculation result"
								>
									<p className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
										Result
									</p>
									<p className="break-words text-2xl font-bold text-primary">
										{result.value}{" "}
										{result.unit && (
											<span className="text-base font-medium">
												{result.unit}
											</span>
										)}
									</p>
									{result.interpretation && (
										<p className="text-sm leading-5">{result.interpretation}</p>
									)}
									{result.details?.map((detail) => (
										<p key={detail} className="text-sm text-muted-foreground">
											{detail}
										</p>
									))}
								</section>
							)}

							<Alert
								variant={
									selected.category === "Clinical Calculators"
										? "destructive"
										: "default"
								}
							>
								<AlertTriangle aria-hidden="true" />
								<AlertTitle>Limitations and safety</AlertTitle>
								<AlertDescription>{selected.warning}</AlertDescription>
							</Alert>

							<section className="space-y-2">
								<h3 className="text-sm font-semibold">Reference sources</h3>
								{selected.sources.length > 0 ? (
									<ul className="space-y-1.5">
										{selected.sources.map((source) => (
											<li key={source.url}>
												<a
													href={source.url}
													target="_blank"
													rel="noopener noreferrer"
													className="inline-flex items-start gap-1.5 text-sm text-primary underline-offset-4 hover:underline"
												>
													<span>{source.label}</span>
													<ExternalLink
														className="mt-0.5 size-3.5 shrink-0"
														aria-hidden="true"
													/>
												</a>
											</li>
										))}
									</ul>
								) : (
									<p className="text-sm text-muted-foreground">
										Source selection and clinical review are pending.
									</p>
								)}
								<p className="text-xs text-muted-foreground">
									References last checked:{" "}
									{formatReviewedDate(selected.lastReviewed, language)}.
									{selected.category === "Clinical Calculators" &&
										" Clinician validation remains required."}
								</p>
							</section>
						</div>

						<DialogFooter className="gap-2 sm:gap-2">
							<Button
								type="button"
								variant="outline"
								onClick={() => {
									setValues({});
									setCalculationError(null);
									setResult(null);
								}}
							>
								Reset
							</Button>
							<Button type="button" onClick={calculate}>
								Calculate
							</Button>
						</DialogFooter>
					</DialogContent>
				)}
			</Dialog>
		</main>
	);
}
