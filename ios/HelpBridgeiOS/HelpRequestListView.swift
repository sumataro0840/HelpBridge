import SwiftUI

struct HelpRequestListView: View {
    @EnvironmentObject private var authStore: AuthStore
    @State private var helpRequests: [HelpRequest] = []
    @State private var isLoading = false
    @State private var errorMessage: String?
    @State private var isShowingCreate = false

    var body: some View {
        NavigationStack {
            List {
                if let user = authStore.user {
                    Section {
                        VStack(alignment: .leading, spacing: 4) {
                            Text(user.name)
                                .font(.headline)
                            Text(user.email ?? "")
                                .font(.subheadline)
                                .foregroundStyle(.secondary)
                        }
                    }
                }

                if let errorMessage {
                    Section {
                        Text(errorMessage)
                            .foregroundStyle(.red)
                    }
                }

                Section {
                    ForEach(helpRequests) { helpRequest in
                        NavigationLink(value: helpRequest) {
                            HelpRequestRow(helpRequest: helpRequest)
                        }
                    }
                }
            }
            .overlay {
                if isLoading && helpRequests.isEmpty {
                    ProgressView()
                }
            }
            .navigationTitle("Requests")
            .navigationDestination(for: HelpRequest.self) { helpRequest in
                HelpRequestDetailView(helpRequestID: helpRequest.id, initialHelpRequest: helpRequest)
            }
            .toolbar {
                ToolbarItem(placement: .topBarLeading) {
                    Button("Logout") {
                        Task {
                            await authStore.logout()
                        }
                    }
                }

                ToolbarItem(placement: .topBarTrailing) {
                    Button {
                        isShowingCreate = true
                    } label: {
                        Image(systemName: "plus")
                    }
                    .accessibilityLabel("New Request")
                }
            }
            .refreshable {
                await loadHelpRequests()
            }
            .task {
                await loadHelpRequests()
            }
            .sheet(isPresented: $isShowingCreate) {
                CreateHelpRequestView { created in
                    helpRequests.insert(created, at: 0)
                }
            }
        }
    }

    @MainActor
    private func loadHelpRequests() async {
        isLoading = true
        errorMessage = nil
        defer { isLoading = false }

        do {
            helpRequests = try await authStore.client.helpRequests()
        } catch {
            errorMessage = error.localizedDescription
        }
    }
}

struct HelpRequestRow: View {
    let helpRequest: HelpRequest

    var body: some View {
        VStack(alignment: .leading, spacing: 6) {
            Text(helpRequest.title)
                .font(.headline)

            Text(helpRequest.description)
                .font(.subheadline)
                .foregroundStyle(.secondary)
                .lineLimit(2)

            HStack {
                Label(helpRequest.location, systemImage: "mappin.and.ellipse")
                Spacer()
                Text(helpRequest.status.capitalized)
            }
            .font(.caption)
            .foregroundStyle(.secondary)
        }
        .padding(.vertical, 4)
    }
}
