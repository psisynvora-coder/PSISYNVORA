import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.model.FailureHandling
import com.kms.katalon.core.configuration.RunConfiguration
import internal.GlobalVariable as GlobalVariable
import iec.Helper

WebUI.openBrowser('')
WebUI.maximizeWindow()
Helper.login('siswa', 'siswa01', 'Siswa@123')
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/siswa/status-waiting-list')
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Siswa_WaitingList/heading_Status_WL'))
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/siswa/posisi-antrean')
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Siswa_PosisiAntrean/heading_Posisi_Antrean'))
WebUI.closeBrowser()
