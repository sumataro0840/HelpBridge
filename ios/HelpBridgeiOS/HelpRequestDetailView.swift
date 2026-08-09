import SwiftUI

struct HelpRequestDetailView: View {
    @EnvironmentObject private var authStore: AuthStore
    let helpRequestID: HelpRequest.ID

    @State private var helpRequest: HelpRequest
    @State private var isLoading = false
    @State private var errorMessage: String?

    init(helpRequestID: HelpRequest.ID, initialHelpRequest: HelpRequest) {
        self.helpRequestID = helpRequestID
        _helpRequest = State(initialValue: initialHelpRequest)
    }

    var body: some View {
        List {
            Section {
                VStack(alignment: .leading, spacing: 12) {
                    Text(helpRequest.title)
                        .font(.title2.bold())

                    Text(helpRequest.description)
                        .foregroundStyle(.primary)
                }
                .padding(.vertical, 6)
            }

            Section("Details") {
                LabeledContent("Location", value: helpRequest.location)
                LabeledContent("Language", value: helpRequest.language)
                LabeledContent("Reward", value: "¥\(helpRequest.reward)")
                LabeledContent("Status", value: helpRequest.status.capitalized)

                if let preferredDatetime = helpRequest.preferredDatetime {
                    LabeledContent("Preferred Time", value: preferredDatetime.formatted(date: .abbreviated, time: .shortened))
                }
            }

            if let requester = helpRequest.requester {
                Section("Requester") {
                    LabeledContent("Name", value: requester.name)

                    if !requester.languages.isEmpty {
                        LabeledContent("Languages", value: requester.languages.joined(separator: ", "))
                    }

                    if let residencePrefecture = requester.residencePrefecture {
                        LabeledContent("Prefecture", value: residencePrefecture)
                    }
                }
            }

            if let errorMessage {
                Section {
                    Text(errorMessage)
                        .foregroundStyle(.red)
                }
            }
        }
        .overlay {
            if isLoading {
                ProgressView()
            }
        }
        .navigationTitle("Request")
        .navigationBarTitleDisplayMode(.inline)
        .refreshable {
            await reload()
        }
        .task {
            await reload()
        }
    }

    @MainActor
    private func reload() async {
        isLoading = true
        errorMessage = nil
        defer { isLoading = false }

        do {
            helpRequest = try await authStore.client.helpRequest(id: helpRequestID)
        } catch {
            errorMessage = error.localizedDescription
        }
    }
}
